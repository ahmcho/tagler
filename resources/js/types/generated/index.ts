export enum AllowedMimeTypesEnum {
    Jpeg = 'image/jpeg',
    Png = 'image/png',
    Webp = 'image/webp',
    Gif = 'image/gif',
    Mpeg4 = 'video/mp4',
    Webm = 'video/webm',
    Mov = 'video/quicktime',
    Mp3 = 'audio/mpeg',
    Wav = 'audio/wav',
    Ogg = 'audio/ogg',
    Bmp = 'image/bmp',
    Zip = 'application/zip',
    Pdf = 'application/pdf',
    PlainText = 'text/plain',
}
export enum BlogImportDriverEnum {
    MySql = 'mysql',
    PostgreSql = 'pgsql',
    Sqlite = 'sqlite',
}
export enum BlogImportErrorEnum {
    HostNotFound = 'host_not_found',
    HostNotLocal = 'host_not_local',
    FileNotFound = 'file_not_found',
    ConnectionFailed = 'connection_failed',
    WrongSource = 'wrong_source',
    NoPosts = 'no_posts',
    DumpInvalid = 'dump_invalid',
    DumpFailed = 'dump_failed',
    DumpTooLarge = 'dump_too_large',
    DumpServer = 'dump_server',
    Busy = 'busy',
    Unexpected = 'unexpected',
}
export enum BlogImportKindEnum {
    Dump = 'dump',
    Analysis = 'analysis',
    Import = 'import',
}
export enum BlogImportPluginEnum {
    None = 'none',
    RainLabTranslate = 'rainlab_translate',
    Polylang = 'polylang',
    Wpml = 'wpml',
    TranslatePress = 'translatepress',
    QTranslate = 'qtranslate',
}
export enum BlogImportSourceEnum {
    October = 'october',
    WordPress = 'wordpress',
}
export enum BlogImportStatusEnum {
    Running = 'running',
    Completed = 'completed',
    Failed = 'failed',
    Cancelled = 'cancelled',
}
export enum BlogImportStepEnum {
    Connecting = 'connecting',
    Loading = 'loading',
    Reading = 'reading',
    Checking = 'checking',
    Images = 'images',
    Deleting = 'deleting',
    Saving = 'saving',
}
export enum BodyFormatEnum {
    Html = 'html',
    Markdown = 'markdown',
}
export enum CacheControlEnum {
    PublicHour = 'public, max-age=3600',
    PublicImmutableYear = 'public, max-age=31536000, immutable',
    PrivateFiveMinutes = 'private, max-age=300',
    PrivateNoStore = 'private, no-store',
    NoStorePrivate = 'no-store, private',
}
export enum CacheKeyEnum {
    SettingsAll = 'settings:all',
    ModulesAll = 'modules:all',
    SetupLock = 'setup:lock',
    ThemeRegistry = 'theme.registry.v4',
    TranslationsVersion = 'translations:version',
    TranslationsLoaded = 'translations:loaded',
    BlogPublicVersion = 'blog.public.version',
    BlogPublic = 'blog.public',
    BlogImportRun = 'blog.import.run',
    BlogImportCancelled = 'blog.import.cancelled',
    PagesPublicVersion = 'pages.public.version',
    PagesPublic = 'pages.public',
}
export enum ContentDispositionEnum {
    Inline = 'inline',
    Attachment = 'attachment',
}
export enum DashboardPeriodEnum {
    SevenDays = '7d',
    ThirtyDays = '30d',
    TwelveMonths = '12m',
}
export enum DateFormatVariantEnum {
    DayMonthYearDot = 'd.m.Y',
    YearMonthDayDash = 'Y-m-d',
    DayMonthYearSlash = 'd/m/Y',
    MonthDayYearSlash = 'm/d/Y',
}
export enum DateTimeFormatVariantEnum {
    DayMonthYearDotTimeWithSeconds = 'd.m.Y H:i:s',
    DayMonthYearDotTime = 'd.m.Y H:i',
    YearMonthDayDashTimeWithSeconds = 'Y-m-d H:i:s',
    DayMonthYearSlashTime = 'd/m/Y H:i',
}
export enum DeliveryStatusEnum {
    Waiting = 'waiting',
    Queued = 'queued',
    Sent = 'sent',
    Failed = 'failed',
    Cancelled = 'cancelled',
}
export enum ForbiddenMimeTypesEnum {
    Php = 'application/x-httpd-php',
    ServerHtml = 'text/html',
    HtAccess = 'text/x-apache-config',
    WindowsExecutable = 'application/x-msdownload',
    WindowsInstaller = 'application/x-msi',
    BatchScript = 'application/x-bat',
    WindowsShortcut = 'application/x-ms-shortcut',
    RegistryFile = 'text/x-ms-regedit',
    ShellScript = 'application/x-sh',
    PowerShellScript = 'application/x-powershell',
    VbScript = 'text/vbscript',
    JavaScript = 'text/javascript',
    WindowsScriptHost = 'application/x-wsh',
    HtaApplication = 'application/hta',
    CgiScript = 'application/x-cgi',
    PerlScript = 'application/x-perl',
    PythonScript = 'text/x-python',
    RubyScript = 'application/x-ruby',
    AspPage = 'application/x-asp',
    JavaServerPage = 'application/x-jsp',
    JavaClass = 'application/java-vm',
    JavaArchive = 'application/java-archive',
    AndroidPackage = 'application/vnd.android.package-archive',
    SharedLibrary = 'application/x-sharedlib',
    MachOBinary = 'application/x-mach-binary',
}
export enum HttpHeaderEnum {
    ContentType = 'Content-Type',
    CacheControl = 'Cache-Control',
    XContentTypeOptions = 'X-Content-Type-Options',
    ContentSecurityPolicy = 'Content-Security-Policy',
    XRobotsTag = 'X-Robots-Tag',
    XTaglerHandler = 'X-Tagler-Handler',
}
export enum HttpHeaderValueEnum {
    NoSniff = 'nosniff',
    SandboxCsp = "default-src 'none'; sandbox",
    NoIndexNoFollow = 'noindex, nofollow',
}
export enum ImagePreviewEnum {
    None = 'none',
    Standard = 'standard',
    Large = 'large',
}
export enum InputValueTypeEnum {
    String = 0,
    Integer = 1,
    Boolean = 2,
    Json = 3,
    File = 4,
}
export enum LocaleEnum {
    Az = 'az',
    En = 'en',
    Ru = 'ru',
}
export enum MediaCategoryEnum {
    Pictures = 'pictures',
    Videos = 'videos',
    Audio = 'audio',
    Documents = 'documents',
    Other = 'other',
}
export enum MediaCollectionEnum {
    AvatarCollection = 'avatar',
    CoverCollection = 'cover',
}
export enum MediaConversionEnum {
    Thumbnail = 'thumbnail',
    Medium = 'medium',
    Large = 'large',
}
export enum MediaProcessingStatusEnum {
    Pending = 'pending',
    Processing = 'processing',
    Ready = 'ready',
    Failed = 'failed',
}
export enum MediaVisibilityEnum {
    Public = 'public',
    Private = 'private',
}
export enum ModelStatusEnum {
    Inactive = 0,
    Active = 1,
}
export enum ModuleEnum {
    Auth = 'auth',
    Blog = 'blog',
    Dashboard = 'dashboard',
    Media = 'media',
    Meta = 'meta',
    Notifications = 'notifications',
    Pages = 'pages',
    Settings = 'settings',
    Theme = 'theme',
    Transfer = 'transfer',
    Translation = 'translation',
}
export enum NotificationAudienceEnum {
    All = 'all',
    Selected = 'selected',
}
export enum NotificationChannelEnum {
    Email = 'email',
    Push = 'push',
}
export enum NotificationStatusEnum {
    Draft = 'draft',
    Scheduled = 'scheduled',
    Sending = 'sending',
    Sent = 'sent',
    Cancelled = 'cancelled',
}
export enum PageCodeHookEnum {
    Init = 'onInit',
    Start = 'onStart',
    End = 'onEnd',
}
export enum PageStatusEnum {
    Draft = 'draft',
    Published = 'published',
    Scheduled = 'scheduled',
}
export enum PostStatusEnum {
    Draft = 'draft',
    Published = 'published',
    Scheduled = 'scheduled',
}
export enum PostViewKeyEnum {
    PostAttribute = 'blog.viewed_post_id',
    SessionKey = 'blog.viewed_posts',
    CountAttribute = 'blog.count_view',
}
export enum SettingInputEnum {
    Text = 'text',
    File = 'file',
    Select = 'select',
    Number = 'number',
    Media = 'media',
}
export enum SettingKeyEnum {
    AppName = 'app_name',
    AppLogo = 'app_logo',
    Favicon = 'favicon',
    BackendPath = 'backend_path',
    DateFormat = 'date_format',
    DateTimeFormat = 'datetime_format',
    TimeFormat = 'time_format',
    Timezone = 'timezone',
    MediaLinkTtlMinutes = 'media_link_ttl_minutes',
    DefaultOgImage = 'default_og_image',
    TwitterSite = 'twitter_site',
    TitleSeparator = 'title_separator',
    MaxImagePreview = 'max_image_preview',
    GoogleVerification = 'google_site_verification',
    BingVerification = 'bing_site_verification',
    YandexVerification = 'yandex_verification',
    BlogPostsPerPage = 'blog_posts_per_page',
}
export enum SocialNetworkEnum {
    YouTube = 'youtube',
    Vimeo = 'vimeo',
    Instagram = 'instagram',
    Facebook = 'facebook',
    TikTok = 'tiktok',
    X = 'x',
    LinkedIn = 'linkedin',
    Telegram = 'telegram',
    Threads = 'threads',
    Pinterest = 'pinterest',
}
export enum SocialPostFormatEnum {
    Landscape = 'landscape',
    Portrait = 'portrait',
    Card = 'card',
}
export enum SubscriberSourceEnum {
    Form = 'form',
    Browser = 'browser',
    Admin = 'admin',
}
export enum SubscriberStatusEnum {
    Active = 'active',
    Unconfirmed = 'unconfirmed',
    Unsubscribed = 'unsubscribed',
}
export enum ThemeAuditEventEnum {
    Imported = 'imported',
    Activated = 'activated',
    SettingsUpdated = 'settings_updated',
    DetailsUpdated = 'details_updated',
    Saved = 'saved',
    Deleted = 'deleted',
    Restored = 'restored',
    Renamed = 'renamed',
    Duplicated = 'duplicated',
    Installed = 'installed',
    Updated = 'updated',
}
export enum ThemeContentTypeEnum {
    Css = 'css',
    Js = 'js',
}
export enum ThemeFontEnum {
    System = 'system',
    Serif = 'serif',
    Mono = 'mono',
}
export enum ThemeSourceTypeEnum {
    Layout = 'layout',
    Partial = 'partial',
    Template = 'template',
    Content = 'content',
    Asset = 'asset',
}
export enum TimeFormatVariantEnum {
    TwelveHour = 'h:i A',
    TwentyFourHour = 'H:i',
}
export enum TransferDocumentEnum {
    Manifest = 'manifest',
    Users = 'users',
    Roles = 'roles',
}
export enum TransferErrorEnum {
    Busy = 'busy',
    InvalidZip = 'invalid_zip',
    UnsupportedFormat = 'unsupported_format',
    MigrationsDiffer = 'migrations_differ',
    UnsafeFile = 'unsafe_file',
    InvalidData = 'invalid_data',
    NoSpace = 'no_space',
    Unexpected = 'unexpected',
}
export enum TransferKindEnum {
    Export = 'export',
    Import = 'import',
}
export enum TransferStatusEnum {
    Queued = 'queued',
    Running = 'running',
    Completed = 'completed',
    Failed = 'failed',
}
export enum TransferStepEnum {
    Checking = 'checking',
    Files = 'files',
    Data = 'data',
    Finishing = 'finishing',
}
export enum TransferTableEnum {
    Settings = 'settings',
    Modules = 'modules',
    Translations = 'translations',
    Themes = 'themes',
    ThemeSources = 'theme_sources',
    ThemeRevisions = 'theme_revisions',
    ThemeSourceRevisions = 'theme_source_revisions',
    MediaFolders = 'media_folders',
    Media = 'media',
    Pages = 'pages',
    PageRevisions = 'page_revisions',
    Series = 'series',
    Categories = 'categories',
    Tags = 'tags',
    Posts = 'posts',
    PostRevisions = 'post_revisions',
    CategoryPost = 'category_post',
    PostTag = 'post_tag',
    ModelTranslations = 'model_translations',
    Mediables = 'mediables',
    SeoMeta = 'seo_meta',
}
export enum TranslationGroupEnum {
    Auth = 'auth',
    Pagination = 'pagination',
    Passwords = 'passwords',
    Validation = 'validation',
    Translations = 'translations',
}
export enum TwitterCardEnum {
    Summary = 'summary',
    SummaryLargeImage = 'summary_large_image',
}
