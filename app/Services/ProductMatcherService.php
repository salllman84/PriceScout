<?php

namespace App\Services;

use App\Domain\Catalog\CatalogGuardrailService;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreListing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Normalizes scraped listing titles, extracts canonical brands and model numbers,
 * and groups identical products across stores under canonical `products` rows.
 */
class ProductMatcherService
{
    private const BATCH_CHUNK_SIZE = 300;

    public function __construct(
        private ?CatalogGuardrailService $guardrailService = null,
    ) {}

    /**
     * Ordered brand alias map (checked case-insensitively with word boundaries).
     * Multi-word aliases appear alongside canonical display names.
     *
     * @var array<string, string>
     */
    private const BRAND_ALIASES = [
        'attack shark' => 'Attack Shark',
        'audio-technica' => 'Audio-Technica',
        'cooler master' => 'Cooler Master',
        'western digital' => 'Western Digital',
        'silicon power' => 'Silicon Power',
        'endgame gear' => 'Endgame Gear',
        'kinera celest' => 'Kinera Celest',
        'royal kludge' => 'Royal Kludge',
        'turtle beach' => 'Turtle Beach',
        'super flower' => 'Super Flower',
        'be quiet!' => 'be quiet!',
        'be quiet' => 'be quiet!',
        'benq zowie' => 'BenQ Zowie',
        'titan army' => 'Titan Army',
        'black shark' => 'Black Shark',
        'team group' => 'TeamGroup',
        'id-cooling' => 'ID-Cooling',
        'sk hynix' => 'SK Hynix',
        '1st player' => '1stPlayer',
        'teamgroup' => 'TeamGroup',
        't-force' => 'TeamGroup',
        '1stplayer' => '1stPlayer',
        'a4 tech' => 'A4Tech',
        'a4tech' => 'A4Tech',
        'superflower' => 'Super Flower',
        'thermalright' => 'Thermalright',
        'silverstone' => 'SilverStone',
        'powercolor' => 'PowerColor',
        'thermaltake' => 'Thermaltake',
        'steelseries' => 'SteelSeries',
        'beyerdynamic' => 'Beyerdynamic',
        'sennheiser' => 'Sennheiser',
        'viewsonic' => 'ViewSonic',
        'remarkable' => 'reMarkable',
        'darkflash' => 'DarkFlash',
        'alienware' => 'Alienware',
        'soundpeats' => 'SoundPEATS',
        'logitech' => 'Logitech',
        'redragon' => 'Redragon',
        'kingston' => 'Kingston',
        'transcend' => 'Transcend',
        'motorola' => 'Motorola',
        'sapphire' => 'Sapphire',
        'phanteks' => 'Phanteks',
        'tronsmart' => 'Tronsmart',
        'gravastar' => 'GravaStar',
        'micropack' => 'Micropack',
        'glorious' => 'Glorious',
        'deepcool' => 'DeepCool',
        'marshall' => 'Marshall',
        'ninjutso' => 'Ninjutso',
        'mountain' => 'Mountain',
        'epomaker' => 'Epomaker',
        'keychron' => 'Keychron',
        'creative' => 'Creative',
        'gigabyte' => 'Gigabyte',
        'tanchjim' => 'TANCHJIM',
        'x-raypad' => 'X-Raypad',
        'seasonic' => 'Seasonic',
        'kingspec' => 'KingSpec',
        'colorful' => 'Colorful',
        'gainward' => 'Gainward',
        'xigmatek' => 'Xigmatek',
        'zentality' => 'Zentality',
        'hyperx' => 'HyperX',
        'corsair' => 'Corsair',
        'crucial' => 'Crucial',
        'seagate' => 'Seagate',
        'samsung' => 'Samsung',
        'sandisk' => 'SanDisk',
        'hiksemi' => 'HikSemi',
        'hikvision' => 'Hikvision',
        'oneplus' => 'OnePlus',
        'infinix' => 'Infinix',
        'nothing' => 'Nothing',
        'biostar' => 'Biostar',
        'gamdias' => 'Gamdias',
        'montech' => 'Montech',
        'toshiba' => 'Toshiba',
        'sabrent' => 'Sabrent',
        'addlink' => 'Addlink',
        'philips' => 'Philips',
        'onikuma' => 'Onikuma',
        'meetion' => 'Meetion',
        'joyroom' => 'Joyroom',
        'easysmx' => 'EasySMX',
        'gamesir' => 'GameSir',
        'wooting' => 'Wooting',
        'tp-link' => 'TP-Link',
        'vention' => 'Vention',
        'edifier' => 'Edifier',
        'clipper' => 'CLIPPER',
        'noctua' => 'Noctua',
        'arctic' => 'ARCTIC',
        'patriot' => 'Patriot',
        'kioxia' => 'Kioxia',
        'g.skill' => 'G.Skill',
        'gskill' => 'G.Skill',
        'lenovo' => 'Lenovo',
        'mchose' => 'MCHOSE',
        'genius' => 'Genius',
        'xiaomi' => 'Xiaomi',
        'huawei' => 'Huawei',
        'realme' => 'Realme',
        'google' => 'Google',
        'nvidia' => 'NVIDIA',
        'asrock' => 'ASRock',
        'inno3d' => 'Inno3D',
        'apacer' => 'Apacer',
        'mcdodo' => 'Mcdodo',
        'haylou' => 'Haylou',
        'baseus' => 'Baseus',
        'elgato' => 'Elgato',
        'fifine' => 'Fifine',
        '8bitdo' => '8BitDo',
        'cougar' => 'Cougar',
        'pulsar' => 'Pulsar',
        'ugreen' => 'UGREEN',
        'fnatic' => 'Fnatic',
        'fractal' => 'Fractal',
        'gamiac' => 'GAMIAC',
        'evesky' => 'Evesky',
        'thunder' => 'Thunder',
        'microsoft' => 'Microsoft',
        'apple' => 'Apple',
        'redmi' => 'Xiaomi',
        'tecno' => 'Tecno',
        'honor' => 'Honor',
        'nokia' => 'Nokia',
        'sparx' => 'Sparx',
        'zotac' => 'ZOTAC',
        'galax' => 'GALAX',
        'palit' => 'Palit',
        'lexar' => 'Lexar',
        'adata' => 'ADATA',
        'lian li' => 'Lian Li',
        'antec' => 'Antec',
        'inwin' => 'InWin',
        'ninja' => 'Ninja',
        'dahua' => 'Dahua',
        'chuwi' => 'Chuwi',
        'intel' => 'Intel',
        'zowie' => 'BenQ Zowie',
        'benq' => 'BenQ',
        'anker' => 'Anker',
        'orico' => 'Orico',
        'dareu' => 'Dareu',
        'marvo' => 'Marvo',
        'havit' => 'Havit',
        'delux' => 'Delux',
        'lamzu' => 'Lamzu',
        'ldnio' => 'LDNIO',
        'nzxt' => 'NZXT',
        'akko' => 'Akko',
        'boya' => 'Boya',
        'rode' => 'Rode',
        'wiwu' => 'WiWU',
        'asus' => 'ASUS',
        'acer' => 'Acer',
        'aula' => 'Aula',
        'boost' => 'Boost',
        'dell' => 'Dell',
        'hoco' => 'HOCO',
        'ease' => 'Ease',
        'hyte' => 'HYTE',
        'sony' => 'Sony',
        'ocuk' => 'OcUK',
        'koss' => 'Koss',
        'ajazz' => 'AJAZZ',
        'jabra' => 'Jabra',
        'maono' => 'Maono',
        'ducky' => 'Ducky',
        'oppo' => 'OPPO',
        'vivo' => 'Vivo',
        'poco' => 'POCO',
        'itel' => 'Itel',
        'sego' => 'Sego',
        'evga' => 'EVGA',
        'netac' => 'Netac',
        'aigo' => 'Aigo',
        'ocpc' => 'OCPC',
        'meizu' => 'Meizu',
        'bloody' => 'Bloody',
        'rapoo' => 'Rapoo',
        'fantech' => 'Fantech',
        'razer' => 'Razer',
        'amd' => 'AMD',
        'xfx' => 'XFX',
        'pny' => 'PNY',
        'aoc' => 'AOC',
        'ktc' => 'KTC',
        'dji' => 'DJI',
        'tcl' => 'TCL',
        'zte' => 'ZTE',
        'pxn' => 'PXN',
        'vgn' => 'VGN',
        'xpg' => 'XPG',
        'cca' => 'CCA',
        'msi' => 'MSI',
        'jbl' => 'JBL',
        'atk' => 'ATK',
        'wd' => 'Western Digital',
        'lg' => 'LG',
        'hp' => 'HP',
    ];

    /**
     * Noise words stripped from normalized_title while keeping brand, model,
     * and core product-category nouns intact.
     *
     * @var list<string>
     */
    private const TITLE_NOISE_WORDS = [
        'gaming', 'rgb', 'argb', 'led', 'backlit', 'backlighting', 'neon', 'illuminate', 'illuminated',
        'wired', 'wireless', 'corded', 'tri-mode', 'quad-mode', 'multi-mode', 'multi-device',
        'bluetooth', 'plug-and-play', 'usb-c', 'usb', 'type-c',
        'mechanical', 'optical', 'magnetic', 'membrane', 'hall-effect', 'analog', 'hot-swappable',
        'ergonomic', 'lightweight', 'ultralight', 'superlight', 'compact', 'portable', 'sleek',
        'silent', 'quietkey', 'comfortkey', 'comfortfit', 'v-track', 'smartkey', 'roundedge',
        'black', 'white', 'grey', 'gray', 'blue', 'red', 'pink', 'purple', 'silver', 'gold',
        'green', 'yellow', 'orange', 'beige', 'lavender', 'magenta', 'carbon', 'mercury',
        'sandstone', 'graphite', 'glacial', 'frost', 'ink', 'smoke', 'ocean', 'ash',
        'glossy', 'matte', 'dark', 'light', 'contour', 'contours', 'comics', 'comic',
        'version', 'edition', 'series', 'layout', 'design', 'technology', 'for', 'with', 'and',
        'lot', 'item', 'open', 'box', 'new', 'original', 'warranty', 'official', 'brand', 'local',
        'direct', 'cosmetic', 'marks', 'refurbished', 'brown', 'storage',
    ];

    /**
     * Tokens that must never be mistaken for model numbers.
     *
     * @var list<string>
     */
    private const SPEC_TOKENS = [
        'RGB', 'ARGB', 'LED', 'LCD', 'TFT', 'OLED', 'QDOLED', 'WOLED', 'IPS', 'VA', 'WVA', 'TN',
        'HDR', 'HDR10', 'FHD', 'QHD', 'WQHD', 'UHD', '4K', '8K', 'ANC', 'DSP', 'ENC', 'THX', 'LDAC',
        'AAC', 'FPS', 'MMO', 'USB', 'USBC', 'HDMI', 'VGA', 'DP', 'AUX', 'PC', 'MAC', 'PS4',
        'PS5', 'XBOX', 'IOS', 'DOS', 'FREEDOS', 'WIN10', 'WIN11', 'W11', 'LOT', 'ISO', 'ANSI', 'TKL',
        'PBT', 'ABS', 'DIY', 'UK', 'US', 'EU', 'DPI', 'CPI', 'HZ', 'KHZ', 'MHZ', 'GHZ', 'MAH', 'BT',
        'HE', 'PRO', 'MAX', 'ULTRA', 'PLUS', 'LITE', 'CORE', 'MINI', 'AIR', 'SE', 'XT', 'V2', 'V3', 'V4',
        'GEN', 'GEN2', 'GEN3', 'GEN4', 'GEN5', '24G', '24GHZ', 'IPX4', '3IN1', '4IN1', '8IN1',
        'TYPEC', 'CHROMA', 'HYPERSPEED', 'LIGHTSYNC', 'LIGHTSPEED', 'SUPERLIGHT',
        'WIRELESS', 'WIRED', 'GAMING', 'OPTICAL', 'MECHANICAL', 'MAGNETIC', 'BLACK', 'MIDNIGHT',
        'STARLIGHT', 'SKY', 'ARCTIC', 'WHITE', 'GREY', 'GRAY', 'BLUE', 'RED', 'PINK', 'PURPLE',
        'SILVER', 'GREEN', 'SPACE', 'NATURAL', 'CARBON', 'QUIET',
        'KEYBOARD', 'MOUSE', 'HEADSET', 'HEADPHONE', 'HEADPHONES', 'EARPHONES',
        'EARBUDS', 'COMBO', 'KEYPAD', 'SWITCH', 'SWITCHES', 'KEYCAPS', 'DRIVER',
        'DRIVERS', 'BATTERY', 'POLLING', 'SENSOR', 'SURROUND', 'AUDIO', 'SOUND',
        'MICROPHONE', 'MIC', 'JACK', 'CABLE', 'DOCK', 'CHARGING', 'WATERPROOF',
        'MULTIMEDIA', 'TRI', 'MODE', 'QUAD', 'MULTI', 'HOT', 'SWAPPABLE', 'GASKET',
        'LOW', 'PROFILE', 'NEON', 'STEREO', 'OVER', 'EAR', 'ON', 'IN', 'DUAL', 'PLUG',
        'PLUGS', 'RIGHT', 'LEFT', 'HAND', 'USE', 'TRACKING', 'BUTTON', 'BUTTONS',
        'AMBIDEXTROUS', 'ADJUSTABLE', 'GESTURE', 'SILENT', 'CLICK', 'CLICKS', 'WHEEL',
        'SCROLL', 'SCROLLING', 'WIDER', 'FEET', 'TEFLON', 'CONFERENCE', 'NOISE',
        'CANCELLING', 'CANCELING', 'ADAPTIVE', 'TRUE', 'PREBUILT', 'CUSTOM', 'FULL',
        'SIZE', 'ONE', 'HANDED', 'RAPID', 'TRIGGER', 'ALUMINUM', 'ALUMINIUM', 'FIBER',
        'MAGNESIUM', 'ALLOY', 'EDITION', 'SERIES', 'LAYOUT', 'ENGLISH', 'SPANISH',
        'NUMPAD', 'NUMERIC', 'NUMBERPAD', 'COMPACT', 'SLEEK', 'DETACHABLE', 'FOLDABLE',
        'ROTATABLE', 'OMNIDIRECTIONAL', 'FLEXIBLE', 'VOLUME', 'KNOB', 'CONTROL',
        'CONTROLS', 'MUTE', 'INLINE', 'ADAPTER', 'EXTENSION', 'SPLITTER', 'STAND',
        'MAT', 'SURFACE', 'SKATES', 'DOTS', 'UNIVERSAL', 'COMPRESSED', 'DUSTER',
        'SMARTCARD', 'READER', 'CONNECTOR', 'BUSINESS', 'PROFESSIONAL', 'CERTIFIED',
        'OPTIMIZED', 'TEAMS', 'SKYPE', 'ESPORTS', 'ULTRA-LIGHTWEIGHT', 'LUBED',
        'PIECES', 'HIFIMAN', 'PLANAR', 'SPATIAL', 'ATMOS', 'DOLBY', 'HYBRID',
        'DYNAMIC', 'BONE', 'CONDUCTION', 'BALANCE', 'BALANCED', 'ARMATURE',
        'CAT5', 'CAT5E', 'CAT6', 'CAT6A', 'CAT7', 'CAT8', 'RJ45', 'RJ11',
        'UTP', 'STP', 'USB2', 'USB3', 'USB4', 'PD3', 'QC3', 'QC4', '1080P',
        '720P', '1200P', '1440P', '2160P', '3MODE', '2MODE', '4MODE', '26AWG', '28AWG',
        '24AWG', '30AWG',
        'DDR3', 'DDR4', 'DDR5', 'LPDDR4', 'LPDDR5', 'LPDDR5X', 'GDDR5', 'GDDR6', 'GDDR6X', 'GDDR7',
        'SODIMM', 'UDIMM', 'DIMM', 'NVME', 'SATA', 'SATA3', 'SATAIII', 'SATA6', 'PCIE', 'PCIE3',
        'PCIE4', 'PCIE5', 'M2', '2280', '2230', 'AM4', 'AM5', 'LGA1200', 'LGA1700', 'LGA1851',
        'ATX', 'MATX', 'ITX', 'EATX', 'BRONZE', 'GOLD', 'PLATINUM', 'TITANIUM', 'MODULAR',
        'TRAY', 'RETAIL', 'BULK', 'REFURBISHED', 'WARRANTY', 'UNLOCKED', 'DIRECT', 'LOCAL',
        'PTA', 'NONPTA', 'APPROVED', 'OFFICIAL', 'ESIM', 'UFS', 'EMMC', 'ROM', 'RAM', 'SSD',
        'HDD', 'CPU', 'GPU', 'PSU', 'LAPTOP', 'NOTEBOOK', 'DESKTOP', 'PROCESSOR', 'GRAPHICS',
        'VIDEO', 'CARD', 'MONITOR', 'DISPLAY', 'SCREEN', 'TABLET', 'PHONE', 'SMARTPHONE',
        'MOBILE', 'WIFI', 'WIFI6', 'WIFI6E', 'WIFI7', '5G', '4G', '3G', 'LTE', 'NFC',
        'RTX', 'GTX', 'RX', 'RYZEN', 'CORE', 'GEFORCE', 'RADEON', 'WINDFORCE', 'MICROEDGE',
        'ANTIGLARE', 'BACKLIT', 'FINGERPRINT', 'TPM', 'VPRO', 'USB30', 'USB32', 'TYPE',
    ];

    /**
     * Allowed modifier tokens that distinguish product variants when appended to a model.
     *
     * @var list<string>
     */
    private const MODEL_MODIFIERS = [
        'PRO', 'MAX', 'ULTRA', 'PLUS', 'LITE', 'CORE', 'MINI', 'AIR',
        'HE', 'SE', 'XT', 'V2', 'V3', 'V4', 'II', 'III', 'DEX',
    ];

    /**
     * Named product line patterns for brands that use model names instead of alphanumeric SKUs.
     *
     * @var array<string, list<string>>
     */
    private const NAMED_MODEL_PATTERNS = [
        'Razer' => [
            '/\b((?:DeathAdder|Viper|Basilisk|BlackShark|BlackWidow|Huntsman|Barracuda|Kraken|Naga|Ornata|Cobra|Tartarus)\s+(?:(?:Essential|Pro|Mini|Lite|Chroma|Hyperspeed|V[2-9]|X|HE|TE|TKL)\b\s*)*)/i',
            '/\b(Pro\s+Click(?:\s+V\d+)?)\b/i',
        ],
        'SteelSeries' => [
            '/\b(Arctis\s+Nova\s+\d+[A-Z]?(?:\s+(?:Wireless|Wired))?(?:\s+Gen\s*\d+)?)\b/i',
            '/\b((?:Arctis|Apex\s+Pro|Apex|Rival|Aerox|Prime)(?:\s+[A-Z0-9]+){1,3})\b/i',
        ],
        'HyperX' => [
            '/\b(Cloud\s+(?:Alpha|Flight|Stinger|Revolver|II|III|I)(?:\s+(?:Core|S|2|3|Pro))*)\b/i',
            '/\b(Alloy\s+Origins(?:\s+\d{2})?%?(?:\s+Core)?)\b/i',
        ],
        'Glorious' => [
            '/\b(Model\s+[DO]-?(?:\s+Wireless)?)(?=\s|$|\()/i',
            '/\b(GMMK(?:\s+\d+)?(?:\s+PRO)?(?:\s+HE)?)\b/i',
        ],
        'ASUS' => [
            '/\b(ROG\s+(?:Azoth|Cetra|Delta|Gladius|Harpe|Keris|Kithara|Pelta|Spatha|Strix\s+(?:Scope|Morph))(?:\s+(?:III|IV|II|X|96|Open|Ace|Origin|Core|Pro|HE|Extreme))*)\b/i',
            '/\b(TUF\s+Gaming\s+[HK]\d+(?:\s+Gen\s*(?:II|2))?)\b/i',
        ],
        'GravaStar' => [
            '/\b(Mercury\s+[A-Z0-9]+(?:\s+(?:Air|Pro))?)\b/i',
        ],
        'Logitech' => [
            '/\b(G\s+Pro\s+X\s+Superlight(?:\s+\d+)?(?:\s+Dex)?)\b/i',
            '/\b(MX\s+(?:Master|Keys)(?:\s+\d+[A-Z]?|\s+S|\s+Mini)?)\b/i',
            '/\b(Brio\s+\d+)\b/i',
        ],
        '8BitDo' => [
            '/\b(Ultimate\s+(?:2C|3-?Mode|2(?:\s+Wireless)?|Bluetooth|C))\b/i',
            '/\b(Pro\s+\d+|SN30\s+Pro(?:\s*\+)?|M30)\b/i',
        ],
        'Sony' => [
            '/\b(INZONE\s+[A-Z0-9-]+(?:\s+II)?)\b/i',
        ],
        'JBL' => [
            '/\b(Tune\s+\d+[A-Z]*)\b/i',
        ],
        'Jabra' => [
            '/\b((?:Evolve|Speak)\s+\d+(?:\s+(?:MS|TE))?)\b/i',
        ],
        'Corsair' => [
            '/\b((?:Skiff|Vanguard\s+Air)\s+\d+)\b/i',
            '/\b(K\d+(?:\s+CORE)?(?:\s+TKL)?(?:\s+RGB\s+AIR)?)\b/i',
            '/\b(VOID\s+(?:(?:WIRELESS|WL)\s+)?(?:V2|2\.0)(?:\s+MAX)?)\b/i',
            '/\b((?:Nightsword|Sabre|Scimitar|Harpoon|Void)(?:\s+v\d+)?(?:\s+(?:Pro|Max|Elite|SE))?)\b/i',
            '/\b(Vengeance(?:\s+(?:RGB|LPX|Pro))?)\b/i',
            '/\b((?:RM|CX|HX|AX|SF|CV)\d{3,4}[exi]*)\b/i',
        ],
        'AMD' => [
            '/\b(Ryzen\s+(?:[3579]|AI\s+[3579]|Threadripper(?:\s+PRO)?)\s+\d{4}[A-Z0-9]*(?:\s+(?:XT|PRO))?)\b/i',
        ],
        'Intel' => [
            '/\b(Core\s+Ultra\s+[579](?:\s+Processor)?\s+\d{3}[A-Z]{0,2}(?:\s+Plus)?)\b/i',
            '/\b(Core\s+i[3579][-\s]+\d{4,5}[A-Z]{0,2})\b/i',
            '/\b(Core\s+[3579](?:\s+Processor)?\s+\d{3}[A-Z]{1,2})\b/i',
        ],
        'Apple' => [
            '/\b(iPhone\s+(?:\d{1,2}[A-Za-z]?|X[RS]?|SE|Air)(?:\s+(?:Pro\s+Max|Pro|Plus|Max|Mini|Air|SE))?)\b/i',
            '/\b(iPad\s+(?:Pro|Air)\s+(?:\d{2}(?:\s*(?:M\d))?|M\d(?:\s+Chip)?(?:\s+\d{2})?))\b/i',
            '/\b(iPad\s+Mini(?:\s+\d+)?)\b/i',
            '/\b(iPad\s+\d{1,2}(?:th)?(?:\s+Gen(?:eration)?)?(?:\s*\(?A\d{2}\)?)?)\b/i',
            '/\b(MacBook\s+(?:Air|Pro)(?:\s+1[3456](?:[-\s]?Inch)?)?(?:.*?\bM[1-6](?:\s+(?:Pro|Max))?)?)\b/i',
        ],
        'Samsung' => [
            '/\b(Galaxy\s+(?:Z\s+(?:Fold|Flip)\s*\d+|S\d{2}(?:\s+(?:Ultra|Plus|\+|FE|Edge))?|A\d{2}[A-Z]?(?:\s+(?:Lite|Ultra|Plus))?|M\d{2}[A-Z]?|F\d{2}[A-Z]?))\b/i',
            '/\b(Galaxy\s+Tab\s+(?:S\d{1,2}|A\d{1,2})(?:\s+(?:Ultra|Plus|\+|FE|Lite))?)\b/i',
            '/\b(Galaxy\s+(?:A|S)\d{1,2}(?:\s+(?:Ultra|Plus|FE|Lite))?)(?=\s+(?:Wifi\s+)?Tab\b)/i',
            '/\b((?:990|980|970|870)\s*(?:PRO|EVO(?:\s+Plus)?|QVO))\b/i',
        ],
        'Google' => [
            '/\b(Pixel\s+\d{1,2}[A-Za-z]?(?:\s+(?:Pro\s+XL|Pro\s+Fold|Pro|XL|Fold|a))?)\b/i',
        ],
        'OnePlus' => [
            '/\b(OnePlus\s+(?:\d{1,2}[RT]?|Nord\s+(?:CE\s*)?\d+[A-Za-z]?(?:\s+Lite)?|Pad\s+\d+(?:\s+(?:Go|Pro))?))\b/i',
        ],
        'Xiaomi' => [
            '/\b(Redmi\s+(?:Note\s+\d{1,2}(?:\s+(?:Pro\s*\+|Pro\s+Max|Pro|Plus|S|C))?|Pad\s+(?:SE|\d+)(?:\s+Pro)?|\d{1,2}[AC]?))\b/i',
            '/\b(Xiaomi\s+(?:\d{2}[TU]?(?:\s+(?:Pro|Ultra))?|Pad\s+\d+(?:\s+Pro)?))\b/i',
        ],
        'POCO' => [
            '/\b(POCO\s+[A-Z]\d+(?:\s+(?:Pro|GT|Ultra))?)\b/i',
        ],
        'Infinix' => [
            '/\b((?:Note|Hot|Smart|Zero|GT)\s+\d{1,2}(?:\s+(?:Pro\s*\+|Pro|Plus|Edge|Flip))?)\b/i',
        ],
        'Tecno' => [
            '/\b((?:Camon|Spark|Pova|Phantom)\s+(?:Go\s+)?\d{1,2}(?:\s+(?:Pro\s*\+|Pro|Premier|Fold))?)\b/i',
        ],
        'Motorola' => [
            '/\b((?:Edge|Moto\s+[GE]|Razr)\s+\d{1,3}(?:\s+(?:Ultra|Pro|Fusion|Neo|Plus|Play|Power))?)\b/i',
        ],
        'OPPO' => [
            '/\b((?:Reno|Find\s+[XN]|F|A)\s*\d{1,3}[A-Z]?(?:\s+(?:Pro|Ultra|Plus|F))?)\b/i',
        ],
        'Vivo' => [
            '/\b((?:X|V|Y|T|S)\d{2,3}[A-Za-z]?(?:\s+(?:Pro|Lite|e))?)\b/i',
        ],
        'Honor' => [
            '/\b((?:Magic|X)\s*[V]?\d{1,3}[A-Za-z]?(?:\s+(?:Pro|Lite|Ultra))?)\b/i',
        ],
        'Nothing' => [
            '/\b(CMF\s+Phone\s+\d+(?:\s+Pro)?|Phone\s*\(\s*\d+[a-z]?\s*\)(?:\s+(?:Plus|Pro))?)\b/i',
        ],
        'HP' => [
            '/\b((?:ProBook|EliteBook|ZBook)\s+\d{3}\s+G\d{1,2})\b/i',
            '/\b(1[3456][-\s][A-Z]{2}\d{4}[A-Z]{2,4})\b/i',
            '/\b(\d{3}[A-Z]?\s+G\d{1,2})\b/i',
            '/\b(Victus\s+\d{2})\b/i',
        ],
        'Lenovo' => [
            '/\b((?:ThinkPad|ThinkBook)\s+[A-Z]\d{2}\s+(?:Gen\s*\d{1,2}|G\d{1,2}))\b/i',
            '/\b((?:IdeaPad\s+Slim|LOQ|Legion|V\d{2})\s+(?:\d{1,2}|[A-Z]\d+)(?:\s+G\d{1,2})?)\b/i',
            '/\b(Tab\s+[MP]\d{1,2}(?:\s+(?:Pro|Plus))?)\b/i',
        ],
        'Kingston' => [
            '/\b(FURY\s+(?:Beast|Renegade)(?:\s+RGB)?)\b/i',
            '/\b(ValueRAM)\b/i',
            '/\b(NV[23]|KC3000|A400)\b/i',
        ],
        'Crucial' => [
            '/\b(P3\s+Plus|P310|P3|P5\s+Plus|T500|T700|BX500|MX500)\b/i',
        ],
        'Western Digital' => [
            '/\b((?:WD\s+)?(?:Black|Blue|Green|Red)\s+SN\d{3,4}X?)\b/i',
            '/\b(SN\d{3,4}X?|SA510)\b/i',
        ],
        'Super Flower' => [
            '/\b(Zillion|Leadex(?:\s+(?:III|VII|VI|V|II))?(?:\s+Gold|\s+Platinum)?|Combat\s+FG)\b/i',
        ],
    ];

    /**
     * Run matching across active store listings and return summary counts.
     *
     * @return array{
     *     processed: int,
     *     matched_by_model: int,
     *     standalone: int,
     *     total_products: int,
     *     multi_store_products: int
     * }
     */
    public function matchAll(bool $onlyUnmatched = false): array
    {
        $query = StoreListing::query()->where('is_active', true)->orderBy('id');

        if ($onlyUnmatched) {
            $query->whereNull('product_id');
        }

        $listings = $query->get([
            'id',
            'store_id',
            'product_id',
            'raw_title',
            'category',
            'department',
            'variant_key',
            'pta_status',
            'original_price',
            'currency',
            'normalized_price_pkr',
            'product_url',
            'image_url',
            'is_active',
            'match_locked',
            'last_scraped_at',
            'created_at',
            'updated_at',
        ]);

        $now = now();
        $matchedByModel = 0;
        $standalone = 0;

        $existingProducts = Product::query()->get([
            'id',
            'slug',
            'normalized_title',
            'brand',
            'model_number',
            'variant_key',
            'pta_status',
            'category',
            'department',
            'image_url',
            'current_min_price_pkr',
            'previous_min_price_pkr',
            'price_dropped_at',
            'created_at',
            'updated_at',
        ]);

        $usedSlugs = [];
        $productsById = [];
        $canonicalByKey = [];

        foreach ($existingProducts as $product) {
            if ($product->slug !== null && $product->slug !== '') {
                $usedSlugs[$product->slug] = true;
            }

            $row = [
                'id' => (int) $product->id,
                'slug' => $product->slug,
                'normalized_title' => (string) $product->normalized_title,
                'brand' => $product->brand,
                'model_number' => $product->model_number,
                'variant_key' => $product->variant_key,
                'pta_status' => $product->pta_status,
                'category' => $product->category,
                'department' => $product->department,
                'image_url' => $product->image_url,
                'current_min_price_pkr' => $product->current_min_price_pkr !== null ? (float) $product->current_min_price_pkr : null,
                'previous_min_price_pkr' => $product->previous_min_price_pkr !== null ? (float) $product->previous_min_price_pkr : null,
                'price_dropped_at' => $product->price_dropped_at,
                'created_at' => $product->created_at ?? $now,
                'updated_at' => $product->updated_at ?? $now,
            ];

            $productsById[$row['id']] = $row;

            if ($product->brand !== null && $product->model_number !== null) {
                $key = $this->canonicalGroupKey(
                    $product->brand,
                    $product->model_number,
                    $product->variant_key,
                    $product->pta_status
                );
                $canonicalByKey[$key] ??= $row['id'];
            }
        }

        $listingCountsByProduct = StoreListing::query()
            ->whereNotNull('product_id')
            ->selectRaw('product_id, COUNT(*) as aggregate')
            ->groupBy('product_id')
            ->pluck('aggregate', 'product_id')
            ->all();

        $newProducts = [];
        $dirtyExistingProductIds = [];
        $touchedExistingCanonicalIds = [];
        $canonicalTitleCandidates = [];
        $canonicalCategoryVotes = [];
        $canonicalDepartments = [];
        $pendingListings = [];

        foreach ($listings as $listing) {
            $rawTitle = $listing->raw_title;
            $category = $listing->category;
            $department = $listing->department ?? ($category ? config("categories.items.{$category}.department") : null);
            $department = is_string($department) && $department !== '' ? $department : null;

            // Preserve admin catalog locks: keep the assigned product_id intact while
            // still counting the listing's price toward current_min_price_pkr below.
            if ((bool) $listing->match_locked && $listing->product_id !== null && isset($productsById[(int) $listing->product_id])) {
                $lockedProductId = (int) $listing->product_id;
                $cur = $productsById[$lockedProductId];
                if ($cur['image_url'] === null && $listing->image_url !== null) {
                    $cur['image_url'] = $listing->image_url;
                    $cur['updated_at'] = $now;
                    $productsById[$lockedProductId] = $cur;
                    $dirtyExistingProductIds[$lockedProductId] = true;
                }

                $pendingListings[] = [
                    'listing' => $listing,
                    'target' => $lockedProductId,
                    'department' => $listing->department ?? $department,
                    'variant_key' => $listing->variant_key,
                    'pta_status' => $listing->pta_status,
                ];

                continue;
            }

            $brand = $this->extractBrand($rawTitle);
            $modelNumber = $this->extractModelNumber($rawTitle, $brand, $category);
            $variantKey = $this->extractVariantKey($rawTitle, $category);
            $ptaStatus = $this->extractPtaStatus($rawTitle, $category);
            $normalizedTitle = $this->normalizeTitle($rawTitle);

            if ($brand !== null && $modelNumber !== null) {
                $matchedByModel++;
                $groupKey = $this->canonicalGroupKey($brand, $modelNumber, $variantKey, $ptaStatus);

                if (isset($canonicalByKey[$groupKey])) {
                    $targetRef = $canonicalByKey[$groupKey];
                    $isNew = is_string($targetRef);
                    $cur = $isNew ? $newProducts[$targetRef] : $productsById[$targetRef];
                    $changed = false;

                    if ($cur['slug'] === null || $cur['slug'] === '') {
                        $slugSeed = $this->buildCanonicalSlugSeed($brand, $modelNumber, $variantKey, $ptaStatus, $normalizedTitle);
                        $cur['slug'] = $this->allocateUniqueSlug($slugSeed, $usedSlugs);
                        $changed = true;
                    }

                    if ($cur['image_url'] === null && $listing->image_url !== null) {
                        $cur['image_url'] = $listing->image_url;
                        $changed = true;
                    }

                    if ($cur['category'] === null && $category !== null) {
                        $cur['category'] = $category;
                        $changed = true;
                    }

                    if ($cur['department'] === null && $department !== null) {
                        $cur['department'] = $department;
                        $changed = true;
                    }

                    if (
                        $normalizedTitle !== ''
                        && strlen($normalizedTitle) < strlen((string) $cur['normalized_title'])
                        && str_contains($normalizedTitle, strtolower($brand))
                    ) {
                        $cur['normalized_title'] = $normalizedTitle;
                        $changed = true;
                    }

                    if ($isNew) {
                        $newProducts[$targetRef] = $cur;
                    } else {
                        $touchedExistingCanonicalIds[$targetRef] = true;
                        if ($changed) {
                            $cur['updated_at'] = $now;
                            $productsById[$targetRef] = $cur;
                            $dirtyExistingProductIds[$targetRef] = true;
                        }
                    }
                } else {
                    $targetRef = 'new_'.count($newProducts);
                    $slugSeed = $this->buildCanonicalSlugSeed($brand, $modelNumber, $variantKey, $ptaStatus, $normalizedTitle);
                    $newProducts[$targetRef] = [
                        'slug' => $this->allocateUniqueSlug($slugSeed, $usedSlugs),
                        'normalized_title' => $normalizedTitle,
                        'brand' => $brand,
                        'model_number' => $modelNumber,
                        'variant_key' => $variantKey,
                        'pta_status' => $ptaStatus,
                        'category' => $category,
                        'department' => $department,
                        'image_url' => $listing->image_url,
                        'current_min_price_pkr' => null,
                        'previous_min_price_pkr' => null,
                        'price_dropped_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    $canonicalByKey[$groupKey] = $targetRef;
                }

                if ($normalizedTitle !== '') {
                    $canonicalTitleCandidates[$targetRef][] = $normalizedTitle;
                }
                if ($category !== null && $category !== '') {
                    $canonicalCategoryVotes[$targetRef][$category] = ($canonicalCategoryVotes[$targetRef][$category] ?? 0) + 1;
                }
                if ($department !== null) {
                    $canonicalDepartments[$targetRef] ??= $department;
                }

                $pendingListings[] = [
                    'listing' => $listing,
                    'target' => $targetRef,
                    'department' => $department,
                    'variant_key' => $variantKey,
                    'pta_status' => $ptaStatus,
                ];

                continue;
            }

            // Standalone fallback: preserve existing ungrouped row when exclusively owned.
            $standalone++;
            $existingProductId = $listing->product_id ? (int) $listing->product_id : null;

            if (
                $existingProductId !== null
                && isset($productsById[$existingProductId])
                && $productsById[$existingProductId]['model_number'] === null
                && ((int) ($listingCountsByProduct[$existingProductId] ?? 0)) <= 1
            ) {
                $cur = $productsById[$existingProductId];
                $newSlug = ($cur['slug'] === null || $cur['slug'] === '')
                    ? $this->allocateUniqueSlug($normalizedTitle, $usedSlugs)
                    : $cur['slug'];
                $newCategory = $category ?? $cur['category'];
                $newDepartment = $department ?? $cur['department'];
                $newImage = $cur['image_url'] ?? $listing->image_url;

                if (
                    $cur['slug'] !== $newSlug
                    || $cur['normalized_title'] !== $normalizedTitle
                    || $cur['brand'] !== $brand
                    || $cur['variant_key'] !== $variantKey
                    || $cur['pta_status'] !== $ptaStatus
                    || $cur['category'] !== $newCategory
                    || $cur['department'] !== $newDepartment
                    || $cur['image_url'] !== $newImage
                ) {
                    $productsById[$existingProductId] = array_merge($cur, [
                        'slug' => $newSlug,
                        'normalized_title' => $normalizedTitle,
                        'brand' => $brand,
                        'variant_key' => $variantKey,
                        'pta_status' => $ptaStatus,
                        'category' => $newCategory,
                        'department' => $newDepartment,
                        'image_url' => $newImage,
                        'updated_at' => $now,
                    ]);
                    $dirtyExistingProductIds[$existingProductId] = true;
                }

                $targetRef = $existingProductId;
            } else {
                $targetRef = 'new_'.count($newProducts);
                $newProducts[$targetRef] = [
                    'slug' => $this->allocateUniqueSlug($normalizedTitle, $usedSlugs),
                    'normalized_title' => $normalizedTitle,
                    'brand' => $brand,
                    'model_number' => null,
                    'variant_key' => $variantKey,
                    'pta_status' => $ptaStatus,
                    'category' => $category,
                    'department' => $department,
                    'image_url' => $listing->image_url,
                    'current_min_price_pkr' => null,
                    'previous_min_price_pkr' => null,
                    'price_dropped_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            $pendingListings[] = [
                'listing' => $listing,
                'target' => $targetRef,
                'department' => $department,
                'variant_key' => $variantKey,
                'pta_status' => $ptaStatus,
            ];
        }

        // Apply canonical title/category/department polish in memory for full runs (and new products).
        foreach ($canonicalTitleCandidates as $targetRef => $candidates) {
            if ($onlyUnmatched && is_int($targetRef)) {
                continue;
            }

            $isNew = is_string($targetRef);
            $cur = $isNew ? $newProducts[$targetRef] : $productsById[$targetRef];
            $changed = false;

            $brandLower = mb_strtolower((string) $cur['brand'], 'UTF-8');
            $preferred = array_values(array_filter(
                $candidates,
                fn (string $t): bool => $brandLower !== '' && str_contains($t, $brandLower)
            ));
            $pool = $preferred !== [] ? $preferred : $candidates;
            usort($pool, fn (string $a, string $b): int => strlen($a) <=> strlen($b));
            $bestTitle = $pool[0] ?? null;

            if ($bestTitle !== null && $bestTitle !== $cur['normalized_title']) {
                $cur['normalized_title'] = $bestTitle;
                $changed = true;
            }

            $votes = $canonicalCategoryVotes[$targetRef] ?? [];
            $bestCategory = null;
            if ($votes !== []) {
                arsort($votes);
                $bestCategory = (string) array_key_first($votes);
                if ($bestCategory !== $cur['category']) {
                    $cur['category'] = $bestCategory;
                    $changed = true;
                }
            } else {
                $bestCategory = $cur['category'];
            }

            $resolvedDept = $bestCategory
                ? (config("categories.items.{$bestCategory}.department") ?? ($canonicalDepartments[$targetRef] ?? null))
                : ($canonicalDepartments[$targetRef] ?? null);
            if (is_string($resolvedDept) && $resolvedDept !== $cur['department']) {
                $cur['department'] = $resolvedDept;
                $changed = true;
            }

            if ($changed) {
                if ($isNew) {
                    $newProducts[$targetRef] = $cur;
                } else {
                    $cur['updated_at'] = $now;
                    $productsById[$targetRef] = $cur;
                    $dirtyExistingProductIds[$targetRef] = true;
                }
            }
        }

        // Compute per-product minimum PKR price across active stores and shift dropped prices in batch.
        $activeStoreLookup = array_flip(
            Store::query()->where('is_active', true)->pluck('id')->all()
        );
        $minPriceByTarget = [];

        foreach ($pendingListings as $item) {
            /** @var StoreListing $listing */
            $listing = $item['listing'];
            if (! isset($activeStoreLookup[(int) $listing->store_id])) {
                continue;
            }

            $targetRef = $item['target'];
            $price = round((float) $listing->normalized_price_pkr, 2);
            $minPriceByTarget[$targetRef] = isset($minPriceByTarget[$targetRef])
                ? min($minPriceByTarget[$targetRef], $price)
                : $price;
        }

        if ($onlyUnmatched && $pendingListings !== []) {
            $touchedIntIds = array_values(array_unique(array_filter(
                array_keys($minPriceByTarget),
                'is_int'
            )));

            foreach (array_chunk($touchedIntIds, self::BATCH_CHUNK_SIZE) as $chunk) {
                $existingMins = StoreListing::query()
                    ->join('stores', 'stores.id', '=', 'store_listings.store_id')
                    ->whereIn('store_listings.product_id', $chunk)
                    ->where('store_listings.is_active', true)
                    ->where('stores.is_active', true)
                    ->groupBy('store_listings.product_id')
                    ->selectRaw('store_listings.product_id, MIN(store_listings.normalized_price_pkr) as min_price')
                    ->pluck('min_price', 'product_id')
                    ->all();

                foreach ($existingMins as $pid => $existingMin) {
                    $pid = (int) $pid;
                    $val = round((float) $existingMin, 2);
                    $minPriceByTarget[$pid] = isset($minPriceByTarget[$pid])
                        ? min($minPriceByTarget[$pid], $val)
                        : $val;
                }
            }
        }

        foreach ($newProducts as $virtualKey => &$newRow) {
            if (isset($minPriceByTarget[$virtualKey])) {
                $newRow['current_min_price_pkr'] = $minPriceByTarget[$virtualKey];
            }
        }
        unset($newRow);

        foreach ($minPriceByTarget as $targetRef => $newMinRaw) {
            if (! is_int($targetRef) || ! isset($productsById[$targetRef])) {
                continue;
            }

            $newMin = round((float) $newMinRaw, 2);
            $cur = $productsById[$targetRef];
            $oldMin = $cur['current_min_price_pkr'];

            if ($oldMin === null) {
                $cur['current_min_price_pkr'] = $newMin;
                $cur['updated_at'] = $now;
                $productsById[$targetRef] = $cur;
                $dirtyExistingProductIds[$targetRef] = true;
            } elseif ($newMin < $oldMin - 0.01) {
                $cur['previous_min_price_pkr'] = round($oldMin, 2);
                $cur['current_min_price_pkr'] = $newMin;
                $cur['price_dropped_at'] = $now;
                $cur['updated_at'] = $now;
                $productsById[$targetRef] = $cur;
                $dirtyExistingProductIds[$targetRef] = true;
            } elseif ($newMin > $oldMin + 0.01) {
                $cur['current_min_price_pkr'] = $newMin;
                $cur['previous_min_price_pkr'] = null;
                $cur['price_dropped_at'] = null;
                $cur['updated_at'] = $now;
                $productsById[$targetRef] = $cur;
                $dirtyExistingProductIds[$targetRef] = true;
            }
        }

        DB::transaction(function () use (
            $newProducts,
            $dirtyExistingProductIds,
            $productsById,
            $pendingListings,
            $onlyUnmatched,
            $touchedExistingCanonicalIds,
            $now,
        ): void {
            $virtualToProductId = [];

            if ($newProducts !== []) {
                $newRows = array_values($newProducts);
                foreach (array_chunk($newRows, self::BATCH_CHUNK_SIZE) as $chunk) {
                    Product::insert($chunk);
                }

                $slugToId = [];
                $newSlugs = array_column($newRows, 'slug');
                foreach (array_chunk($newSlugs, 500) as $slugChunk) {
                    $pairs = Product::query()->whereIn('slug', $slugChunk)->pluck('id', 'slug')->all();
                    foreach ($pairs as $slug => $id) {
                        $slugToId[(string) $slug] = (int) $id;
                    }
                }

                foreach ($newProducts as $virtualKey => $row) {
                    $virtualToProductId[$virtualKey] = $slugToId[$row['slug']];
                }
            }

            if ($dirtyExistingProductIds !== []) {
                $productUpdates = [];
                foreach (array_keys($dirtyExistingProductIds) as $pid) {
                    $productUpdates[] = $productsById[$pid];
                }

                foreach (array_chunk($productUpdates, self::BATCH_CHUNK_SIZE) as $chunk) {
                    Product::upsert(
                        $chunk,
                        ['id'],
                        [
                            'slug',
                            'normalized_title',
                            'brand',
                            'model_number',
                            'variant_key',
                            'pta_status',
                            'category',
                            'department',
                            'image_url',
                            'current_min_price_pkr',
                            'previous_min_price_pkr',
                            'price_dropped_at',
                            'updated_at',
                        ]
                    );
                }
            }

            $listingUpdates = [];
            foreach ($pendingListings as $item) {
                /** @var StoreListing $listing */
                $listing = $item['listing'];
                $target = $item['target'];
                $finalProductId = is_string($target) ? $virtualToProductId[$target] : (int) $target;
                $newDept = $item['department'] ?? $listing->department;

                if (
                    (int) $listing->product_id === $finalProductId
                    && $listing->department === $newDept
                    && $listing->variant_key === $item['variant_key']
                    && $listing->pta_status === $item['pta_status']
                ) {
                    continue;
                }

                $listingUpdates[] = [
                    'id' => (int) $listing->id,
                    'store_id' => (int) $listing->store_id,
                    'product_id' => $finalProductId,
                    'raw_title' => $listing->raw_title,
                    'category' => $listing->category,
                    'department' => $newDept,
                    'variant_key' => $item['variant_key'],
                    'pta_status' => $item['pta_status'],
                    'original_price' => $listing->original_price,
                    'currency' => $listing->currency,
                    'normalized_price_pkr' => $listing->normalized_price_pkr,
                    'product_url' => $listing->product_url,
                    'image_url' => $listing->image_url,
                    'is_active' => (bool) $listing->is_active,
                    'last_scraped_at' => $listing->last_scraped_at,
                    'created_at' => $listing->created_at ?? $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($listingUpdates, self::BATCH_CHUNK_SIZE) as $chunk) {
                StoreListing::upsert(
                    $chunk,
                    ['id'],
                    ['product_id', 'department', 'variant_key', 'pta_status', 'updated_at']
                );
            }

            if ($listingUpdates !== []) {
                $updatedListingIds = array_column($listingUpdates, 'id');
                foreach (array_chunk($updatedListingIds, self::BATCH_CHUNK_SIZE) as $chunk) {
                    $placeholders = implode(',', array_fill(0, count($chunk), '?'));
                    DB::update(
                        "UPDATE price_histories
                         SET product_id = (
                             SELECT store_listings.product_id
                             FROM store_listings
                             WHERE store_listings.id = price_histories.store_listing_id
                         )
                         WHERE store_listing_id IN ({$placeholders})",
                        $chunk
                    );
                }
            }

            $this->pruneOrphanedProducts();

            if ($onlyUnmatched && $touchedExistingCanonicalIds !== []) {
                $this->refreshCanonicalTitles(array_keys($touchedExistingCanonicalIds));
            }
        });

        $multiStoreProducts = (int) DB::query()
            ->fromSub(
                DB::table('store_listings')
                    ->join('stores', 'stores.id', '=', 'store_listings.store_id')
                    ->where('store_listings.is_active', true)
                    ->where('stores.is_active', true)
                    ->whereNotNull('store_listings.product_id')
                    ->select('store_listings.product_id')
                    ->groupBy('store_listings.product_id')
                    ->havingRaw('COUNT(DISTINCT store_listings.store_id) >= 2'),
                'multi_store_counts'
            )
            ->count();

        CatalogNavigationService::clearCache();

        try {
            app(\App\Domain\Alerts\PriceAlertEvaluatorService::class)->evaluate();
        } catch (\Throwable) {
            // Never allow alert evaluation errors to fail catalog matching.
        }

        return [
            'processed' => $listings->count(),
            'matched_by_model' => $matchedByModel,
            'standalone' => $standalone,
            'total_products' => Product::count(),
            'multi_store_products' => $multiStoreProducts,
        ];
    }

    /**
     * Match a single StoreListing to a canonical or standalone Product.
     * Returns true if grouped by brand + model_number, false if standalone fallback.
     */
    public function matchListing(StoreListing $listing): bool
    {
        if ((bool) $listing->match_locked && $listing->product_id !== null) {
            return false;
        }

        $rawTitle = $listing->raw_title;
        $category = $listing->category;
        $department = $listing->department ?? ($category ? config("categories.items.{$category}.department") : null);
        $brand = $this->extractBrand($rawTitle);
        $modelNumber = $this->extractModelNumber($rawTitle, $brand, $category);
        $variantKey = $this->extractVariantKey($rawTitle, $category);
        $ptaStatus = $this->extractPtaStatus($rawTitle, $category);
        $normalizedTitle = $this->normalizeTitle($rawTitle);

        if ($brand !== null && $modelNumber !== null) {
            $product = Product::query()
                ->where('brand', $brand)
                ->where('model_number', $modelNumber)
                ->when(
                    $variantKey === null,
                    fn ($q) => $q->whereNull('variant_key'),
                    fn ($q) => $q->where('variant_key', $variantKey)
                )
                ->when(
                    $ptaStatus === null,
                    fn ($q) => $q->whereNull('pta_status'),
                    fn ($q) => $q->where('pta_status', $ptaStatus)
                )
                ->first();

            if ($product === null) {
                $slugSeed = trim(implode(' ', array_filter([
                    $brand,
                    $modelNumber,
                    $variantKey,
                    $ptaStatus ? str_replace('_', ' ', $ptaStatus) : null,
                ])));

                $product = Product::create([
                    'slug' => $this->generateUniqueSlug($slugSeed !== '' ? $slugSeed : $normalizedTitle),
                    'normalized_title' => $normalizedTitle,
                    'brand' => $brand,
                    'model_number' => $modelNumber,
                    'variant_key' => $variantKey,
                    'pta_status' => $ptaStatus,
                    'category' => $category,
                    'department' => is_string($department) ? $department : null,
                    'image_url' => $listing->image_url,
                ]);
            } else {
                $updates = [];

                if ($product->slug === null) {
                    $slugSeed = trim(implode(' ', array_filter([
                        $brand,
                        $modelNumber,
                        $variantKey,
                        $ptaStatus ? str_replace('_', ' ', $ptaStatus) : null,
                    ])));
                    $updates['slug'] = $this->generateUniqueSlug($slugSeed !== '' ? $slugSeed : $normalizedTitle, $product->id);
                }

                if ($product->image_url === null && $listing->image_url !== null) {
                    $updates['image_url'] = $listing->image_url;
                }

                if ($product->category === null && $category !== null) {
                    $updates['category'] = $category;
                }

                if ($product->department === null && is_string($department)) {
                    $updates['department'] = $department;
                }

                // Prefer a shorter, cleaner canonical title when multiple stores match.
                if (
                    $normalizedTitle !== ''
                    && strlen($normalizedTitle) < strlen($product->normalized_title)
                    && str_contains($normalizedTitle, strtolower($brand))
                ) {
                    $updates['normalized_title'] = $normalizedTitle;
                }

                if ($updates !== []) {
                    $product->update($updates);
                }
            }

            $this->syncListingMetadata($listing, $product->id, $department, $variantKey, $ptaStatus);

            return true;
        }

        // Standalone fallback: keep unmatchable listings visible without duplicating on re-run.
        $existingProduct = $listing->product_id ? Product::find($listing->product_id) : null;

        if (
            $existingProduct !== null
            && $existingProduct->model_number === null
            && ! $existingProduct->listings()->where('id', '!=', $listing->id)->exists()
        ) {
            $standaloneUpdates = [
                'normalized_title' => $normalizedTitle,
                'brand' => $brand,
                'variant_key' => $variantKey,
                'pta_status' => $ptaStatus,
                'category' => $category ?? $existingProduct->category,
                'department' => is_string($department) ? $department : $existingProduct->department,
                'image_url' => $existingProduct->image_url ?? $listing->image_url,
            ];

            if ($existingProduct->slug === null) {
                $standaloneUpdates['slug'] = $this->generateUniqueSlug($normalizedTitle, $existingProduct->id);
            }

            $existingProduct->update($standaloneUpdates);
            $this->syncListingMetadata($listing, $existingProduct->id, $department, $variantKey, $ptaStatus);
        } else {
            $standaloneProduct = Product::create([
                'slug' => $this->generateUniqueSlug($normalizedTitle),
                'normalized_title' => $normalizedTitle,
                'brand' => $brand,
                'model_number' => null,
                'variant_key' => $variantKey,
                'pta_status' => $ptaStatus,
                'category' => $category,
                'department' => is_string($department) ? $department : null,
                'image_url' => $listing->image_url,
            ]);

            $this->syncListingMetadata($listing, $standaloneProduct->id, $department, $variantKey, $ptaStatus);
        }

        return false;
    }

    /**
     * Clean noise words and punctuation from a raw title while preserving brand,
     * model number, and core product nouns for readable canonical display and search.
     */
    public function normalizeTitle(string $rawTitle): string
    {
        $title = $this->sanitizeTitle($rawTitle);
        $title = preg_replace('/\bA4\s+Tech\b/i', 'A4Tech', $title) ?? $title;

        // Remove parenthetical manufacturer SKUs and bracketed switch/lot tags.
        $title = preg_replace('/\((?:RZ|90|CH|CA|FD|GLO|PER|981|920|910)[^)]*\)/i', ' ', $title) ?? $title;
        $title = preg_replace('/\((?:lot\s*item|open\s*box|lot)\)/i', ' ', $title) ?? $title;
        $title = preg_replace('/\[[^\]]*\]/', ' ', $title) ?? $title;

        // Replace delimiters with spaces and lowercase using UTF-8-safe mb_strtolower.
        $title = mb_strtolower(preg_replace('/[|,;:\/\\\\–—]+/u', ' ', $title) ?? $title, 'UTF-8');

        $tokens = preg_split('/\s+/u', trim($title)) ?: [];
        $noiseLookup = array_flip(self::TITLE_NOISE_WORDS);
        $kept = [];

        foreach ($tokens as $token) {
            $trimmed = trim($token, ".-_()[]'\"");
            if ($trimmed === '') {
                continue;
            }

            if (isset($noiseLookup[$trimmed])) {
                continue;
            }

            // Deduplicate consecutive identical words (e.g. "aula aula f99").
            if ($kept !== [] && end($kept) === $trimmed) {
                continue;
            }

            $kept[] = $trimmed;
        }

        $normalized = implode(' ', $kept);

        return Str::limit($normalized !== '' ? $normalized : mb_strtolower(trim($rawTitle), 'UTF-8'), 500, '');
    }

    /**
     * Extract the canonical brand name from a raw product title.
     * Picks the earliest match in the title (breaking ties by longest alias).
     */
    public function extractBrand(string $rawTitle): ?string
    {
        $title = $this->sanitizeTitle($rawTitle);
        $bestPos = PHP_INT_MAX;
        $bestLen = 0;
        $bestBrand = null;

        foreach (self::BRAND_ALIASES as $alias => $canonical) {
            $pattern = '/(?<![A-Za-z0-9])'.preg_quote($alias, '/').'(?![A-Za-z0-9])/i';
            if (preg_match($pattern, $title, $match, PREG_OFFSET_CAPTURE) === 1) {
                $pos = $match[0][1];
                $len = strlen($alias);

                if ($pos < $bestPos || ($pos === $bestPos && $len > $bestLen)) {
                    $bestPos = $pos;
                    $bestLen = $len;
                    $bestBrand = $canonical;
                }
            }
        }

        $guardrails = $this->guardrails();
        $dbMatch = $guardrails->detectAliasMatchInTitle($title);
        if ($dbMatch !== null) {
            if (
                $dbMatch['position'] < $bestPos
                || ($dbMatch['position'] === $bestPos && $dbMatch['length'] >= $bestLen)
            ) {
                $bestBrand = $dbMatch['brand'];
            }
        }

        return $guardrails->normalizeBrand($bestBrand);
    }

    private function guardrails(): CatalogGuardrailService
    {
        return $this->guardrailService ??= app(CatalogGuardrailService::class);
    }

    /**
     * Extract a normalized canonical model number from a raw title.
     * Returns null when no reliable model identifier can be found.
     */
    public function extractModelNumber(string $rawTitle, ?string $brand = null, ?string $category = null): ?string
    {
        // Do not group replacement parts/accessories (feet, skates, switch sets, keycaps)
        // under the main mouse/keyboard product model.
        if (preg_match('/\b(?:mouse\s+feet|skates|grip\s+tape|switch\s+set|keycap\s+set|for\s+model\s+[a-z0-9])\b/i', $rawTitle) === 1) {
            return null;
        }

        $clean = $this->prepareTitleForModelExtraction($rawTitle);

        // 0. Dedicated GPU chipset matching so "RTX 5060 Ti 8GB" vs "16GB" share a clean model key.
        if ($category === 'gpus' || (
            $category !== 'laptops'
            && preg_match('/\b(?:GeForce|Radeon|Graphics\s+Card|Video\s+Card)\b/i', $clean) === 1
        )) {
            if (preg_match('/\b((?:RTX|GTX)\s*\d{4}(?:\s*(?:Ti(?:\s+SUPER)?|SUPER))?|GT\s*\d{3,4}|RX\s*\d{4}(?:\s*(?:XTX|XT|GRE))?|Arc\s*[AB]\d{3})\b/i', $clean, $gpuMatch) === 1) {
                $gpu = strtoupper(trim(preg_replace('/\s+/', ' ', $gpuMatch[1]) ?? $gpuMatch[1]));

                return preg_replace('/^(RTX|GTX|GT|RX)(\d{3,4})/', '$1 $2', $gpu) ?? $gpu;
            }
        }

        // 1. Check named product lines first (e.g. Razer DeathAdder Essential, Apple iPhone 17 Pro, AMD Ryzen 7 9800X3D).
        if ($brand !== null && isset(self::NAMED_MODEL_PATTERNS[$brand])) {
            foreach (self::NAMED_MODEL_PATTERNS[$brand] as $pattern) {
                if (preg_match($pattern, $clean, $match) === 1) {
                    $model = $this->normalizeModelToken($match[1], preserveSpaces: true, rawTitle: $clean, brand: $brand);

                    // For series-named laptops (ProBook 460 G11, IdeaPad Slim 3, etc.), append CPU/GPU tier so differing CPUs stay separate.
                    if ($category === 'laptops' && ! preg_match('/^(?:MACBOOK|.*\b\d{4}[A-Z]{2,}|[A-Z]{2}\d{2}[A-Z]{2,})/', $model)) {
                        $cpuTier = $this->extractLaptopCpuTier($clean);
                        $gpuTag = $this->extractLaptopGpuTag($clean);
                        $suffixes = array_filter([$cpuTier, $gpuTag]);
                        if ($suffixes !== []) {
                            $model .= ' '.implode(' ', $suffixes);
                        }
                    }

                    return $model;
                }
            }
        }

        // 2. Strip brand alias tokens so brand names containing digits (e.g. A4Tech) don't interfere.
        $withoutBrand = $this->stripBrandFromTitle($clean, $brand);

        // 3. Strip technical spec tokens (DPI, Hz, mAh, mm, Gbps, W, 1080p, 2.4GHz, etc.).
        $withoutSpecs = $this->stripTechnicalSpecs($withoutBrand);

        // 3b. For SKU-driven accessory brands (UGREEN, Baseus, Vention, Orico), prefer their 5-digit SKU code first.
        if (in_array($brand, ['UGREEN', 'Baseus', 'Vention', 'Orico'], true)) {
            if (preg_match('/\b(\d{5}[A-Z]?)\b/i', $withoutSpecs, $match) === 1) {
                return strtoupper($match[1]);
            }
        }

        // 4. Tokenize and find the primary alphanumeric model token (+ immediate variant modifiers).
        $tokens = preg_split('/[\s,;|\/()\[\]]+/', $withoutSpecs) ?: [];
        $specLookup = array_flip(self::SPEC_TOKENS);
        $modifierLookup = array_flip(self::MODEL_MODIFIERS);

        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            $rawToken = trim($tokens[$i], ".-_'\"");
            if ($rawToken === '') {
                continue;
            }

            // Fix encoding glitches like "BM?2466" -> "BM-2466".
            $rawToken = str_replace('?', '-', $rawToken);
            $upper = strtoupper($rawToken);

            // Split fused suffixes like "X3PRO" or "L30PRO" into "X3" + "PRO" for consistent matching.
            $expanded = $this->splitFusedModifier($upper);
            $primary = $expanded[0];
            $fusedModifier = $expanded[1] ?? null;

            $compact = str_replace('-', '', $primary);

            if (isset($specLookup[$compact]) || isset($specLookup[$primary])) {
                continue;
            }

            if ($this->isValidAlphanumericModel($primary)) {
                $parts = [$compact];

                if ($fusedModifier !== null) {
                    $parts[] = $fusedModifier;
                }

                // Capture up to 2 immediate variant modifiers (e.g. "PRO", "V2", "MAX", "HE", "2").
                $lookahead = 0;
                for ($j = $i + 1; $j < $count && $lookahead < 2; $j++) {
                    $next = strtoupper(trim($tokens[$j], ".-_'\""));
                    if ($next === '') {
                        continue;
                    }

                    if (isset($modifierLookup[$next]) || ($parts !== [$compact] && in_array($next, ['2', '3'], true))) {
                        $parts[] = $next;
                        $lookahead++;
                    } else {
                        break;
                    }
                }

                return implode(' ', array_unique($parts));
            }
        }

        // 5. Fallback for numeric-only SKU brands (e.g. UGREEN 45792, 80701, 90855).
        if (in_array($brand, ['UGREEN', 'Rapoo'], true)) {
            if (preg_match('/\b(\d{4,5}[A-Z]?)\b/i', $withoutSpecs, $match) === 1) {
                return strtoupper($match[1]);
            }
        }

        return null;
    }

    /**
     * Extract a normalized variant key (e.g. "8GB-256GB", "16GB-512GB", "8GB", "750W", "1TB")
     * so products differing by storage, RAM, VRAM, or wattage stay cleanly separated.
     */
    public function extractVariantKey(string $rawTitle, ?string $category = null): ?string
    {
        $title = $this->sanitizeTitle($rawTitle);

        // Normalize Paklap hyphenated forms like "8-GB" -> "8GB", "1-TB" -> "1TB", "8G" (GPU).
        $title = preg_replace('/\b(\d+)\s*-\s*(GB|TB)\b/i', '$1$2', $title) ?? $title;

        // 1. Power supplies differentiate primarily by wattage (e.g. 650W vs 750W vs 850W).
        if ($category === 'psus' || preg_match('/\b(?:power\s+supply|psu|80\s*\+?\s*plus)\b/i', $title) === 1) {
            if (preg_match('/\b([3-9]\d{2}|1\d{3}|2\d{3})\s*W\b/i', $title, $m) === 1) {
                return $m[1].'W';
            }
        }

        // 2. GPUs differentiate primarily by VRAM capacity (e.g. 8GB vs 16GB).
        if ($category === 'gpus' || (
            $category !== 'laptops'
            && preg_match('/\b(?:GeForce|Radeon|GDDR[567]X?|Graphics\s+Card|Video\s+Card)\b/i', $title) === 1
        )) {
            if (preg_match('/\b0?(\d{1,2})\s*GB?\s*(?=GDDR|\b)/i', $title, $m) === 1) {
                $vram = (int) $m[1];
                if (in_array($vram, [2, 4, 6, 8, 10, 12, 16, 20, 24, 32, 48], true)) {
                    return $vram.'GB';
                }
            }

            if (preg_match('/\b0?(4|6|8|10|12|16|20|24|32|48)\s*GB?\b/i', $title, $m) === 1) {
                return ((int) $m[1]).'GB';
            }

            return null;
        }

        // 3. RAM kits differentiate by capacity + DDR generation + speed + laptop SODIMM form factor.
        if ($category === 'ram') {
            $parts = [];

            if (preg_match('/\b(4|8|12|16|24|32|48|64|96|128)\s*GB\b/i', $title, $m) === 1) {
                $parts[] = ((int) $m[1]).'GB';
            }

            if (preg_match('/\b(DDR[345])\b/i', $title, $m) === 1) {
                $parts[] = strtoupper($m[1]);
            }

            if (preg_match('/\b([2-8]\d{3})\s*(?:MHz|MT\/s)?\b/i', $title, $m) === 1) {
                $speed = (int) $m[1];
                if ($speed >= 1600 && $speed <= 9200) {
                    $parts[] = (string) $speed;
                }
            }

            if (preg_match('/\b(?:SO-?DIMM|Laptop\s+(?:RAM|Memory))\b/i', $title) === 1) {
                $parts[] = 'SODIMM';
            }

            return $parts !== [] ? implode('-', $parts) : null;
        }

        // 4. SSDs & storage drives differentiate by capacity (e.g. 256GB, 512GB, 1TB, 2TB).
        if ($category === 'ssds') {
            if (preg_match('/\b(\d+(?:\.\d+)?)\s*(TB|GB)\b/i', $title, $m) === 1) {
                return strtoupper($m[1].$m[2]);
            }

            return null;
        }

        // 5. Mobiles, tablets, and laptops differentiate by RAM + Storage or Storage alone (ignoring dedicated GPU VRAM).
        if (in_array($category, ['mobiles', 'tablets', 'laptops', null], true)) {
            $clean = preg_replace('/\b(?:RTX|GTX|RX|Arc)\s+\d{4}(?:\s+(?:Ti|Super|XT))?(?:\s+\d{1,2}\s*GB?)?/i', ' ', $title) ?? $title;
            $clean = preg_replace('/\b\d{1,2}\s*GB?\s*(?:GDDR\d+X?|GC\b|VRAM\b)/i', ' ', $clean) ?? $clean;

            // Match explicit paired RAM/Storage forms first: "8GB/256GB", "(16GB-512GB SSD)", "8GB - 512GB".
            if (preg_match('/\b(3|4|6|8|12|16|18|24|32|36|48|64|96|128)\s*GB?\s*(?:RAM\s*)?(?:\/|-|\+)\s*(\d{2,4}\s*GB|\d+\s*TB)(?=\b|\s|$|\))/i', $clean, $m) === 1) {
                $ram = ((int) $m[1]).'GB';
                $storage = strtoupper(preg_replace('/\s+/', '', $m[2]) ?? $m[2]);

                return "{$ram}-{$storage}";
            }

            $ram = null;
            $storage = null;

            if (preg_match('/\b0?(3|4|6|8|12|16|18|24|32|36|48|64)\s*GB\s*(?:RAM|DDR\d?[A-Z]?|LPDDR\d?[A-Z]?|Memory|Unified)/i', $clean, $m) === 1) {
                $ram = ((int) $m[1]).'GB';
            }

            if (preg_match('/\b(\d+\s*TB|(?:32|64|128|256|500|512|1000|1024)\s*GB)(?:\s*(?:NVMe|M\.2|PCIe|UFS|eMMC|SSD|HDD|ROM|Storage))?/i', $clean, $m) === 1) {
                $candidate = strtoupper(preg_replace('/\s+/', '', $m[1]) ?? $m[1]);
                // Do not mistake 32GB/64GB labeled explicitly as RAM for storage.
                if (preg_match('/\b'.preg_quote($m[1], '/').'\s*(?:RAM|DDR\d|LPDDR\d|Memory)/i', $clean) !== 1) {
                    $storage = $candidate;
                }
            }

            // Fallback RAM lookup when storage is already present (e.g. Paklap "8GB 512GB SSD").
            if ($ram === null && $storage !== null) {
                $withoutStorage = preg_replace('/\b'.preg_quote($storage, '/').'\b/i', ' ', $clean, 1) ?? $clean;
                if (preg_match('/\b0?(3|4|6|8|12|16|18|24|32|48|64)\s*GB\b/i', $withoutStorage, $m) === 1) {
                    $ram = ((int) $m[1]).'GB';
                }
            }

            if ($ram !== null && $storage !== null) {
                return "{$ram}-{$storage}";
            }

            return $storage;
        }

        return null;
    }

    /**
     * Extract PTA approval status from phone/tablet listing titles so PTA Approved,
     * Non-PTA, and JV tiers never merge under the same canonical product.
     */
    public function extractPtaStatus(string $rawTitle, ?string $category = null): ?string
    {
        $title = $this->sanitizeTitle($rawTitle);

        if (preg_match('/\b(?:non[\s-]*pta|without\s+pta)\b/i', $title) === 1) {
            return 'non_pta';
        }

        if (
            in_array($category, ['mobiles', 'tablets', null], true)
            && preg_match('/\b(?:jv(?:\s+(?:sim|locked|chip))?|sim\s+locked)\b/i', $title) === 1
        ) {
            return 'jv';
        }

        if (preg_match('/\b(?:official\s+pta|pta\s*(?:approved|verified)?)\b/i', $title) === 1) {
            return 'pta_approved';
        }

        return null;
    }

    /**
     * Sanitize encoding artifacts, HTML entities, and dash characters.
     */
    private function sanitizeTitle(string $rawTitle): string
    {
        $decoded = html_entity_decode($rawTitle, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $decoded = mb_convert_encoding($decoded, 'UTF-8', 'UTF-8');
        $decoded = str_replace(
            ["\u{FFFD}", "\u{2010}", "\u{2011}", "\u{2012}", "\u{2013}", "\u{2014}", "\u{2015}", "\u{2212}", "\xC2\xA0"],
            [' ', '-', '-', '-', ' - ', ' - ', ' - ', '-', ' '],
            $decoded
        );

        return trim(preg_replace('/\s+/u', ' ', $decoded) ?? $decoded);
    }

    /**
     * Prepare a title specifically for model extraction without discarding model-relevant words.
     */
    private function prepareTitleForModelExtraction(string $rawTitle): string
    {
        $title = $this->sanitizeTitle($rawTitle);
        $title = preg_replace('/\bA4\s+Tech\b/i', 'A4Tech', $title) ?? $title;

        // Strip parenthetical/trailing part SKUs (e.g. "(RZ01-03850100-R3M1)", "- 981-000588").
        $title = preg_replace('/\((?:RZ|90|CH|CA|FD|GLO|PER|981|920|910)[^)]*\)/i', ' ', $title) ?? $title;
        $title = preg_replace('/-\s*\d{3}-\d{5,6}\b/', ' ', $title) ?? $title;
        $title = preg_replace('/\[[^\]]*\]/', ' ', $title) ?? $title;
        $title = preg_replace('/\((?:lot\s*item|open\s*box|lot|[^)]*switch(?:es)?[^)]*)\)/i', ' ', $title) ?? $title;

        return $title;
    }

    /**
     * Strip the extracted brand name (and common aliases) from the title.
     */
    private function stripBrandFromTitle(string $title, ?string $brand): string
    {
        if ($brand === null) {
            return $title;
        }

        $result = preg_replace('/(?<![A-Za-z0-9])'.preg_quote($brand, '/').'(?![A-Za-z0-9])/i', ' ', $title) ?? $title;

        foreach (self::BRAND_ALIASES as $alias => $canonical) {
            if ($canonical === $brand) {
                $result = preg_replace('/(?<![A-Za-z0-9])'.preg_quote($alias, '/').'(?![A-Za-z0-9])/i', ' ', $result) ?? $result;
            }
        }

        foreach ($this->guardrails()->getGuardrails()['aliases'] as $alias => $canonical) {
            if ($canonical === $brand) {
                $result = preg_replace('/(?<![A-Za-z0-9])'.preg_quote($alias, '/').'(?![A-Za-z0-9])/i', ' ', $result) ?? $result;
            }
        }

        return $result;
    }

    /**
     * Remove spec numbers and units so they are never extracted as model numbers.
     */
    private function stripTechnicalSpecs(string $title): string
    {
        $patterns = [
            '/\b\d[\d,]*\s*dpi\b/i',
            '/\b\d+(?:\.\d+)?\s*(?:k?hz|mhz|ghz)\b/i',
            '/\b\d+(?:\.\d+)?\s*(?:gbps|mbps|kbps|mt\/s)\b/i',
            '/\b\d+(?:\.\d+)?\s*(?:watts?|w)\b/i',
            '/\b\d{3,4}p\b/i',
            '/\b\d+(?:\.\d+)?\s*(?:v|amp|a|tb|gb|mb|fps|awg|nits)\b/i',
            '/\b\d+\s*-?\s*(?:gb|tb)\b/i',
            '/\b\d+-?bit\b/i',
            '/\b(?:gddr[567]x?|lpddr[45]x?|ddr[345])\b/i',
            '/\b(?:lga|socket)\s*\d{3,4}\b/i',
            '/\bpcie\s*\d+(?:\.\d+)?(?:\s*x\d+)?\b/i',
            '/\bcl\d{2}\b/i',
            '/\b\d{1,2}(?:th|st|nd|rd|h)\s+gen(?:eration)?\b/i',
            '/\b\d+\s*-?\s*(?:cores?|threads?)\b/i',
            '/\b\d+(?:\.\d+)?\s*(?:-?inch(?:es)?|"|\'\')\b/i',
            '/\b[1-9]\d?k(?:@\d+hz)?\b/i',
            '/\b\d+\s*mah\b/i',
            '/\b\d+(?:\.\d+)?\s*(?:mm|cm|m|g|kg|ml|ft|ms)\b/i',
            '/\b\d+(?:-|\s*)hours?\b/i',
            '/\b\d+h\b/i',
            '/\b2\.4\s*g(?:hz)?\b/i',
            '/\b(?:bt|bluetooth)\s*\d(?:\.\d)?\b/i',
            '/\b\d\.\d\b/',
            '/\b(?:usb|pd|qc)\s*[234](?:\.\d)?\b/i',
            '/\bcat\s*[5678][ae]?\b/i',
            '/\b(?:paw|pmw)\s*\d{4}(?:max)?\b/i',
            '/\b\d{2,3}%\b/',
            '/\b\d{2,3}-?keys?\b/i',
            '/\b\d+\s*(?:pcs|pieces|million|buttons?|way|modes?|layers?|pin)\b/i',
            '/\b\d{1,2}-?(?:in-one|in-?\d{1,2}|mode)\b/i',
            '/\biso\s*\d+\b/i',
            '/\bt=[01]\b/i',
            '/\bJBLT\d+[A-Z]*\b/i',
        ];

        return preg_replace($patterns, ' ', $title) ?? $title;
    }

    /**
     * Split fused trailing modifiers like "X3PRO" -> ["X3", "PRO"].
     *
     * @return list<string>
     */
    private function splitFusedModifier(string $token): array
    {
        if (preg_match('/^([A-Z0-9-]*\d[A-Z0-9-]*?)(PRO|MAX|ULTRA)$/i', $token, $match) === 1) {
            return [$match[1], strtoupper($match[2])];
        }

        return [$token];
    }

    /**
     * Determine whether a token looks like a valid alphanumeric model code.
     */
    private function isValidAlphanumericModel(string $token): bool
    {
        $compact = str_replace('-', '', $token);

        if (strlen($compact) < 2 || strlen($compact) > 16) {
            return false;
        }

        $hasLetter = preg_match('/[A-Z]/', $compact) === 1;
        $hasDigit = preg_match('/\d/', $compact) === 1;

        if (! ($hasLetter && $hasDigit)) {
            return false;
        }

        // Exclude common non-model 2-char alphanumeric tokens like "3D", "2D", "V2", "V3", "V4".
        if (preg_match('/^(?:V[1-4]|[23]D)$/', $compact) === 1) {
            return false;
        }

        if (preg_match('/^[A-Z]\d$/', $compact) === 1) {
            // Allow short series models like K1, R1, R3, H3, H5, V9, X6.
            return preg_match('/^[FGHKMRVX]\d$/', $compact) === 1;
        }

        return true;
    }

    /**
     * Extract coarse CPU family tier (e.g. I3, I5, I7, I9, U5, U7, R3, R5, R7) from laptop titles.
     */
    private function extractLaptopCpuTier(string $title): ?string
    {
        if (preg_match('/\b(?:Core\s+)?Ultra\s+([579])\b/i', $title, $m) === 1) {
            return 'U'.$m[1];
        }

        if (preg_match('/\b(?:Core\s+i|Ci)([3579])\b/i', $title, $m) === 1) {
            return 'I'.$m[1];
        }

        if (preg_match('/\bRyzen\s+([3579])\b/i', $title, $m) === 1) {
            return 'R'.$m[1];
        }

        return null;
    }

    /**
     * Extract dedicated GPU chipset tag (e.g. RTX 5050) from laptop titles so differing GPUs stay separate.
     */
    private function extractLaptopGpuTag(string $title): ?string
    {
        if (preg_match('/\b((?:RTX|GTX|RX)\s*\d{4}(?:\s*Ti)?)\b/i', $title, $m) === 1) {
            return strtoupper(trim(preg_replace('/\s+/', ' ', $m[1]) ?? $m[1]));
        }

        return null;
    }

    /**
     * Sync matched listing metadata and foreign key in a single update when changed.
     */
    private function syncListingMetadata(
        StoreListing $listing,
        int $productId,
        mixed $department,
        ?string $variantKey,
        ?string $ptaStatus,
    ): void {
        $updates = [];

        if ($listing->product_id !== $productId) {
            $updates['product_id'] = $productId;
        }

        if (is_string($department) && $listing->department !== $department) {
            $updates['department'] = $department;
        }

        if ($listing->variant_key !== $variantKey) {
            $updates['variant_key'] = $variantKey;
        }

        if ($listing->pta_status !== $ptaStatus) {
            $updates['pta_status'] = $ptaStatus;
        }

        if ($updates !== []) {
            $listing->update($updates);
        }
    }

    /**
     * Generate a URL-friendly, guaranteed-unique slug for a canonical product.
     */
    private function generateUniqueSlug(string $baseText, ?int $ignoreProductId = null): string
    {
        $baseSlug = trim(Str::slug(Str::limit($baseText, 120, '')), '-');
        if ($baseSlug === '') {
            $baseSlug = 'product';
        }

        $candidate = $baseSlug;
        $suffix = 2;

        while (
            Product::query()
                ->where('slug', $candidate)
                ->when($ignoreProductId !== null, fn ($q) => $q->where('id', '!=', $ignoreProductId))
                ->exists()
        ) {
            $candidate = Str::limit($baseSlug, 240, '').'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    /**
     * Normalize a matched named model string into uppercase canonical form.
     */
    private function normalizeModelToken(
        string $model,
        bool $preserveSpaces = false,
        string $rawTitle = '',
        ?string $brand = null,
    ): string {
        $upper = strtoupper(trim(preg_replace('/\s+/', ' ', $model) ?? $model));
        $upper = str_replace(['%', '+'], ['', ' PLUS'], $upper);
        $upper = trim(preg_replace('/\s+/', ' ', $upper) ?? $upper);

        // Normalize Intel CPU spacing & drop optional "PROCESSOR" word inside Core Ultra names.
        $upper = preg_replace('/^CORE\s+ULTRA\s+([579])\s+PROCESSOR\s+/', 'CORE ULTRA $1 ', $upper) ?? $upper;
        $upper = preg_replace('/^CORE\s+([3579])\s+PROCESSOR\s+/', 'CORE $1 ', $upper) ?? $upper;
        $upper = preg_replace('/^CORE\s+(I[3579])[-\s]+(\d{4,5}[A-Z]{0,2})$/', 'CORE $1-$2', $upper) ?? $upper;

        // Normalize Apple iPad Pro / Air / 11th Gen & MacBook strings cleanly across stores.
        if ($brand === 'Apple') {
            if (preg_match('/^IPAD\s+(PRO|AIR)\s+(?:(1[13])\s+)?M(\d)(?:\s+CHIP)?(?:\s+(1[13]))?$/', $upper, $m) === 1) {
                $size = $m[2] !== '' ? $m[2] : ($m[4] ?? '');
                $upper = trim("IPAD {$m[1]} {$size} M{$m[3]}");
                $upper = preg_replace('/\s+/', ' ', $upper) ?? $upper;
            } elseif (preg_match('/^IPAD\s+(\d{1,2})(?:TH)?(?:\s+GEN(?:ERATION)?)?(?:\s*\(?(A\d{2})\)?)?$/', $upper, $m) === 1) {
                $upper = isset($m[2]) && $m[2] !== '' ? "IPAD {$m[1]} {$m[2]}" : "IPAD {$m[1]}";
            } elseif (preg_match('/^MACBOOK\s+(AIR|PRO)\b.*\b(M[1-6](?:\s+(?:PRO|MAX))?)$/', $upper, $m) === 1) {
                $size = preg_match('/\b(1[3456])\b/', $upper, $s) === 1 ? $s[1].' ' : '';
                $upper = "MACBOOK {$m[1]} {$size}{$m[2]}";
            }
        }

        // Normalize Samsung "Galaxy A11 Wifi Tab" -> "GALAXY TAB A11".
        if ($brand === 'Samsung' && preg_match('/^GALAXY\s+([AS]\d{1,2}(?:\s+PLUS)?)$/', $upper, $m) === 1 && preg_match('/\bTab\b/i', $rawTitle) === 1) {
            $upper = 'GALAXY TAB '.$m[1];
        }

        // Normalize Lenovo ThinkPad "Gen 4" <-> "G4".
        $upper = preg_replace('/\bGEN\s*(\d{1,2})\b/', 'G$1', $upper) ?? $upper;

        // Normalize Corsair Void Wireless v2 / WL 2.0 variants to VOID V2 (preserving MAX).
        $upper = preg_replace('/^VOID\s+(?:(?:WIRELESS|WL)\s+)?(?:V2|2\.0)(\s+MAX)?$/', 'VOID V2$1', $upper) ?? $upper;

        // Normalize SteelSeries "ARCTIS NOVA 7 WIRELESS GEN 2" -> "ARCTIS NOVA 7 GEN 2".
        $upper = preg_replace('/\s+WIRELESS(?=\s+GEN\s*\d+)/', '', $upper) ?? $upper;

        if (! $preserveSpaces) {
            $upper = str_replace('-', '', $upper);
        } elseif (! preg_match('/^(?:CORE\s+I[3579]-|1[3456]-)/', $upper)) {
            // Remove hyphens in codes like KBD-H75 -> KBDH75 while keeping trailing "MODEL D-" and Intel/HP laptop hyphens.
            $upper = preg_replace('/(?<=[A-Z0-9])-(?=[A-Z0-9])/', '', $upper) ?? $upper;
        }

        return trim($upper);
    }

    /**
     * Remove any `products` rows that no longer have any associated `store_listings`.
     */
    private function pruneOrphanedProducts(): void
    {
        Product::query()->whereDoesntHave('listings')->delete();
    }

    /**
     * Build a stable composite lookup key for canonical product grouping in memory.
     */
    private function canonicalGroupKey(string $brand, string $modelNumber, ?string $variantKey, ?string $ptaStatus): string
    {
        return $brand."\0".$modelNumber."\0".($variantKey ?? '')."\0".($ptaStatus ?? '');
    }

    /**
     * Build the preferred URL-slug seed text for a canonical product.
     */
    private function buildCanonicalSlugSeed(
        string $brand,
        string $modelNumber,
        ?string $variantKey,
        ?string $ptaStatus,
        string $fallbackNormalizedTitle,
    ): string {
        $seed = trim(implode(' ', array_filter([
            $brand,
            $modelNumber,
            $variantKey,
            $ptaStatus ? str_replace('_', ' ', $ptaStatus) : null,
        ])));

        return $seed !== '' ? $seed : $fallbackNormalizedTitle;
    }

    /**
     * Allocate a guaranteed-unique slug in O(1) memory and reserve it immediately.
     *
     * @param  array<string, bool>  $usedSlugs
     */
    private function allocateUniqueSlug(string $baseText, array &$usedSlugs): string
    {
        $baseSlug = trim(Str::slug(Str::limit($baseText, 120, '')), '-');
        if ($baseSlug === '') {
            $baseSlug = 'product';
        }

        $candidate = $baseSlug;
        $suffix = 2;

        while (isset($usedSlugs[$candidate])) {
            $candidate = Str::limit($baseSlug, 240, '').'-'.$suffix;
            $suffix++;
        }

        $usedSlugs[$candidate] = true;

        return $candidate;
    }

    /**
     * Ensure each canonical product's normalized_title reflects its cleanest active listing title.
     *
     * @param  list<int>|null  $productIds
     */
    private function refreshCanonicalTitles(?array $productIds = null): void
    {
        $now = now();
        $query = Product::query()
            ->whereNotNull('model_number')
            ->with(['listings' => function ($q): void {
                $q->where('is_active', true)->select('id', 'product_id', 'raw_title', 'category', 'department');
            }]);

        if ($productIds !== null) {
            $query->whereIn('id', $productIds);
        }

        $query->chunkById(self::BATCH_CHUNK_SIZE, function ($products) use ($now): void {
            $batchUpdates = [];

            foreach ($products as $product) {
                $updates = [];

                $candidates = $product->listings
                    ->map(fn (StoreListing $l): string => $this->normalizeTitle($l->raw_title))
                    ->filter(fn (string $t): bool => $t !== '');

                if ($candidates->isNotEmpty()) {
                    $brandLower = mb_strtolower((string) $product->brand, 'UTF-8');
                    $preferred = $candidates->filter(
                        fn (string $t): bool => $brandLower !== '' && str_contains($t, $brandLower)
                    );

                    $best = ($preferred->isNotEmpty() ? $preferred : $candidates)
                        ->sortBy(fn (string $t): int => strlen($t))
                        ->first();

                    if ($best !== null && $best !== $product->normalized_title) {
                        $updates['normalized_title'] = $best;
                    }
                }

                $bestCategory = $product->listings
                    ->pluck('category')
                    ->filter()
                    ->countBy()
                    ->sortDesc()
                    ->keys()
                    ->first();

                if ($bestCategory !== null && $bestCategory !== $product->category) {
                    $updates['category'] = $bestCategory;
                }

                $resolvedDepartment = $bestCategory
                    ? config("categories.items.{$bestCategory}.department")
                    : $product->listings->pluck('department')->filter()->first();

                if (is_string($resolvedDepartment) && $resolvedDepartment !== $product->department) {
                    $updates['department'] = $resolvedDepartment;
                }

                $slug = $product->slug;
                if ($slug === null) {
                    $slugSeed = $this->buildCanonicalSlugSeed(
                        (string) $product->brand,
                        (string) $product->model_number,
                        $product->variant_key,
                        $product->pta_status,
                        $updates['normalized_title'] ?? $product->normalized_title,
                    );
                    $slug = $this->generateUniqueSlug($slugSeed, $product->id);
                    $updates['slug'] = $slug;
                }

                if ($updates !== []) {
                    $batchUpdates[] = [
                        'id' => (int) $product->id,
                        'slug' => $slug,
                        'normalized_title' => $updates['normalized_title'] ?? $product->normalized_title,
                        'brand' => $product->brand,
                        'model_number' => $product->model_number,
                        'variant_key' => $product->variant_key,
                        'pta_status' => $product->pta_status,
                        'category' => $updates['category'] ?? $product->category,
                        'department' => $updates['department'] ?? $product->department,
                        'image_url' => $product->image_url,
                        'created_at' => $product->created_at ?? $now,
                        'updated_at' => $now,
                    ];
                }
            }

            if ($batchUpdates !== []) {
                Product::upsert(
                    $batchUpdates,
                    ['id'],
                    ['slug', 'normalized_title', 'category', 'department', 'updated_at']
                );
            }
        });
    }
}
