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
