#!/usr/bin/env bash
# Собирает артефакт релиза DriveIt: код коммита + production-vendor + собранные ассеты.
#
# Артефакт выкатывается на прод как есть: на сервере нет ни git, ни composer, ни npm
# (см. driveit-infra/deploy-driveit). Сборка идёт из git-архива, поэтому в артефакт
# попадает ровно то, что закоммичено — .env, storage, node_modules остаются за бортом.
#
# Использование: scripts/build-release.sh <sha> [каталог-вывода]
# Требует: git, composer и php с расширениями из composer.lock (в CI — setup-php).
set -Eeuo pipefail

sha="${1:?usage: build-release.sh <sha> [outdir]}"
outdir="${2:-dist}"
[[ $sha =~ ^[0-9a-f]{40}$ ]] || { echo "build-release: sha must be 40 hex characters" >&2; exit 1; }

tmp="$(mktemp -d)"
trap 'rm -rf -- "$tmp"' EXIT
root="$tmp/release"
mkdir -p "$root" "$outdir"

# safe.directory=$PWD: сборка умеет идти из контейнера под root (локальная проверка),
# где каталог принадлежит другому пользователю и git иначе откажется читать репозиторий.
git -c safe.directory="$PWD" archive --format=tar "$sha" | tar -x -C "$root"
[[ -f $root/artisan ]] || { echo "build-release: $sha is not an application tree" >&2; exit 1; }
# Ассеты собираются на машине разработчика и коммитятся; расхождение с коммитом
# ловит отдельный gate в CI, поэтому здесь достаточно проверить наличие манифеста.
[[ -f $root/public/build/manifest.json ]] || {
    echo "build-release: public/build/manifest.json is missing in $sha" >&2
    exit 1
}

# vendor ставится из lock-файла этого коммита прямо в дерево релиза: composer
# сканирует автозагрузку относительно composer.json, поэтому каталоги приложения
# (app, database, …) должны быть на месте. --no-scripts: манифест пакетов Laravel
# соберётся сам при первом запуске (bootstrap/cache в релизе доступен на запись).
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    --no-progress --no-scripts --working-dir "$root"
[[ -d $root/vendor ]] || { echo "build-release: composer did not create vendor/" >&2; exit 1; }

archive="$outdir/driveit-$sha.tar.gz"
tar -czf "$archive" -C "$root" .
sha256sum "$archive" | cut -d' ' -f1 > "$outdir/driveit-$sha.sha256"
printf 'release %s: %s (%s bytes), sha256 %s\n' "$sha" "$archive" \
    "$(wc -c < "$archive")" "$(cat "$outdir/driveit-$sha.sha256")"
