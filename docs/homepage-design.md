# Главная DriveIt

Главная повторяет приложенный макет 1200 × 1312: фиолетовая шапка с горным знаком, закатный баннер с внедорожником, волнистая граница, декоративная дорога, лента и правая колонка. Дублирующие вкладки под баннером удалены.

Контейнер: 1124 px, включая боковые поля по 16 px. На широком экране колонки делят доступное пространство в пропорции 729:330 с промежутком 32 px. От 821 до 980 px карточки становятся вертикальными внутри двух колонок; до 820 px лента занимает всю ширину, боковые панели идут ниже. До 600 px панели тоже становятся одноколоночными. Указанные размеры не ограничивают высоту текста: длинные заголовки и отсутствие обложки поддерживаются отдельно.

Данные ленты, статистика, профиль, категории, страницы пагинации и популярные записи поступают из Laravel. Гость видит приглашение войти; авторизованный пользователь — свой профиль; напоминание о почте показывается только до подтверждения. Меню пользователя, меню записи, меню сортировки и мобильная навигация используют доступные с клавиатуры нативные `details`/`summary`. Выбор сортировки открывает существующие страницы рейтингов.

## Графика

Новые фоны созданы встроенным генератором изображений по приложенному референсу и сохранены в репозитории в WebP. Изображения публикаций берутся из самих публикаций. Логотип, волны, дорога и подвал — SVG. Ниже финальные промпты новых растровых ресурсов.

### `public/images/rd/photo/hero-sunset.webp`

> Panoramic website hero background for DriveIt. Use the attached webpage mockup only as reference for its top banner artwork. Create only the clean illustration used behind the heading: a silver off-road SUV viewed from the front left three-quarter angle (front grille facing left), black rooftop cargo box, on a rocky alpine overlook at sunset, mountain lake and blue violet snow-capped mountains, amber pine trees at edges, warm orange pink sky. Match the reference banner's rich detailed illustrated look and composition closely. Panoramic horizontal image, approximately 3:1. Put the complete SUV including roofbox and wheels in the rightmost third, leave left 40 percent as dark indigo quiet negative space suitable for white HTML text, middle shows mountains, lake and sunset. No UI, no lettering, no logo, no buttons, no cards, no white waves, no page mockup, no borders. Only the landscape and vehicle illustration.

### `public/images/rd/photo/profile-road.webp`

> Small panoramic profile cover for the DriveIt sidebar. Input image is a reference. Create only a clean landscape illustration matching the small profile-card cover at the upper right of the attached mockup: soft peach pink sunset sky, layered purple alpine mountain ridges, golden road winding from the bottom right into the distance on a hillside, a few dark purple pine tree silhouettes on the far right. Rich illustrated style matching the reference. Very wide horizontal composition, about 3:1. No cars, no people, no logos, no text, no interface, no cards, no avatars, no borders. Only the landscape, preserve negative sky space.

## Уточнения по макету (Figma «Главная / Десктоп» 3:55)

- **Превью карточек** — прямоугольник со скруглением 4 px, без скоса. Раньше в вёрстке было скругление 12 px, `clip-path` со срезанным краем и оранжевый шеврон у правого края бортжурнала — в макете их нет. Пропорции: бортжурнал 403×148 (2.72), маршрут 368×122 (3.0), статья 312×164 (1.9) на карточке 729 px.
- **Карточка статьи** — картинка в правой колонке 45 % ширины карточки, кнопка «Читать статью» стоит в текстовой колонке под метриками (не поверх картинки).
- **Карточка профиля** — радиус 4 (в том числе у белой панели), обложка 89 px, панель внахлёст 5 px, аватар 52 px с белой обводкой 3 px, статистика тремя колонками по 103 px с отступом 10 px и штрихами-разделителями 1×36 px.
- **Карточка «Мои публикации»** (вместо «Разделов», которых в макете больше нет) — заголовок 20/900, три строки по 34 px (иконка 24, подпись 14, счётчик-пилюля 38×24 r=12 на `#efe8f8`), кнопка «Управлять постами» 188×34 r=12, декор `images/rd/shapes/publications-firs.svg` высотой 64 px в обрез карточки. Счётчики (37 / 2 / 1) — тестовые, из макета: логика подсчёта не заводилась.
- **Пагинация** остаётся прежней: `x-rd.pagination` рисуется по `hasPages()`, а не всегда, как в макете.
- Расхождение, оставленное сознательно: карточка «Читают сейчас» сохранила прежние отступы (`padding 14/18`, заголовок 21 px), в макете — 12/19 и 20 px.

## Доработки (вторая итерация)

- **Дорога с машиной** — это картинка из макета (`images/rd/shapes/road-cars.webp`, узел «Пунктир маршрута» 3:105), а не нарисованный вручную SVG: в макете видимый слой — растровая заливка фрейма, а векторные слои линии и машины скрыты (`visible: false`). Картинка масштабируется целиком, поэтому машина остаётся колёсами на штрихах при любой ширине; на мобильном дорога сжимается пропорционально (≈20 px против 43 px на десктопе, как в мобильных фреймах макета). Высота дороги выросла с 32 до 43 px — отступы заголовка «Последние записи» пересчитаны (`margin: 4px 0 12px`), чтобы карточки встали на 431 px, как в макете.
- **Превью записей** — прямоугольные кропы из макета (узлы `46:208`, `I3:113;46:271`, `I3:137;46:289`, экспорт ×3): раньше ассеты были вырезами с прозрачными скошенными краями, из-за чего на карточках «просвечивал» фон и край выглядел срезанным.
- **Иконка настроек** в карточке профиля — шестерёнка из макета (была «солнце»).
- **Иконки подвала** — из макета (узлы `58:429`, `58:434`, `58:441`): у прежних не хватало деталей (буквы «i» в круге, линий документа, точек в облачке). Соцсети и остальной подвал не менялись.
