<?php

use PHPUnit\Framework\TestCase;
use RMM\FrontendDashboard\RestApiController;

if (!class_exists('WP_Error')) {
    class WP_Error {
        public $code;
        public $message;
        public $data;
        public $errors = [];

        public function __construct($code = '', $message = '', $data = []) {
            $this->code    = $code;
            $this->message = $message;
            $this->data    = $data;
            if ($code !== '') {
                $this->errors[$code][] = $message;
            }
        }

        public function add($code, $message, $data = '') {
            if ($this->code === '') {
                $this->code    = $code;
                $this->message = $message;
                $this->data    = $data;
            }
            $this->errors[$code][] = $message;
        }

        public function get_error_code() {
            return $this->code;
        }

        public function get_error_message($code = '') {
            if ($code !== '' && !empty($this->errors[$code])) {
                return $this->errors[$code][0];
            }
            return $this->message;
        }

        public function get_error_messages($code = '') {
            if ($code !== '') {
                return $this->errors[$code] ?? [];
            }
            $all = [];
            foreach ($this->errors as $messages) {
                $all = array_merge($all, $messages);
            }
            return $all;
        }

        public function get_error_data() {
            return $this->data;
        }
    }
}

if (!class_exists('WP_REST_Request')) {
    class WP_REST_Request {
        private $params;
        private $headers;

        public function __construct(array $params = [], array $headers = []) {
            $this->params = $params;
            $this->headers = array_change_key_case($headers, CASE_LOWER);
        }

        public function get_header($name) {
            return $this->headers[strtolower($name)] ?? '';
        }

        public function get_param($key) {
            return $this->params[$key] ?? null;
        }

        public function has_param($key) {
            return array_key_exists($key, $this->params);
        }
    }
}

if (!class_exists('WC_Product_Simple')) {
    class WC_Product_Simple {
        public $id = 0;
        public $parent_id = 0;
        public $name = '';
        public $status = 'publish';
        public $short_description = '';
        public $regular_price = '';
        public $price = '';
        public $sale_price = '';
        public $stock_status = 'instock';
        public $manage_stock = false;
        public $stock_quantity = null;
        public $image_id = 0;
        public $gallery_ids = [];

        public function get_id() {
            return $this->id;
        }

        public function get_parent_id() {
            return $this->parent_id;
        }

        public function set_name($name) {
            $this->name = $name;
        }

        public function set_status($status) {
            $this->status = $status;
        }

        public function get_status() {
            return $this->status;
        }

        public function set_short_description($desc) {
            $this->short_description = $desc;
        }

        public function set_regular_price($price) {
            $this->regular_price = $price;
        }

        public function get_regular_price() {
            return $this->regular_price;
        }

        public function set_price($price) {
            $this->price = $price;
        }

        public function set_sale_price($price) {
            $this->sale_price = $price;
        }

        public function get_sale_price() {
            return $this->sale_price;
        }

        public function set_stock_status($status) {
            $this->stock_status = $status;
        }

        public function get_stock_status() {
            return $this->stock_status;
        }

        public function is_in_stock() {
            return $this->stock_status !== 'outofstock';
        }

        public function managing_stock() {
            return (bool) $this->manage_stock;
        }

        public function has_enough_stock($quantity) {
            if (!$this->managing_stock() || $this->stock_quantity === null) {
                return $this->is_in_stock();
            }
            return $this->is_in_stock() && ((int) $this->stock_quantity >= (int) $quantity);
        }

        public function set_image_id($id) {
            $this->image_id = $id;
        }

        public function get_image_id() {
            return $this->image_id;
        }

        public function set_gallery_image_ids($ids) {
            $this->gallery_ids = $ids;
        }

        public function get_gallery_image_ids() {
            return $this->gallery_ids;
        }

        public function save() {
            if (!$this->id) {
                $this->id = ++$GLOBALS['rmm_test_next_product_id'];
            }
            $GLOBALS['rmm_test_products'][$this->id] = $this;
            $GLOBALS['rmm_test_posts'][$this->id]    = (object) [
                'ID'           => $this->id,
                'post_type'    => 'product',
                'post_status'  => $this->status,
                'post_title'   => $this->name,
                'post_excerpt' => $this->short_description,
                'post_content' => '',
            ];
            return $this->id;
        }
    }
}

if (!function_exists('__')) {
    function __($text, $domain = 'default') {
        return $text;
    }
}

if (!function_exists('sanitize_key')) {
    function sanitize_key($key) {
        return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $key));
    }
}

if (!function_exists('sanitize_text_field')) {
    function sanitize_text_field($str) {
        return trim(strip_tags((string) $str));
    }
}

if (!function_exists('sanitize_textarea_field')) {
    function sanitize_textarea_field($str) {
        return trim(strip_tags((string) $str));
    }
}

if (!function_exists('esc_url_raw')) {
    function esc_url_raw($url) {
        return (string) $url;
    }
}

if (!function_exists('rest_ensure_response')) {
    function rest_ensure_response($data) {
        return $data;
    }
}

if (!function_exists('term_exists')) {
    function term_exists($term, $taxonomy = '') {
        return !empty($GLOBALS['rmm_test_existing_terms'][$taxonomy][(int) $term]);
    }
}

if (!function_exists('get_post')) {
    function get_post($post_id) {
        return $GLOBALS['rmm_test_posts'][(int) $post_id] ?? null;
    }
}

if (!function_exists('get_post_mime_type')) {
    function get_post_mime_type($post_id) {
        $post = $GLOBALS['rmm_test_posts'][(int) $post_id] ?? null;
        return ($post && isset($post->post_mime_type)) ? $post->post_mime_type : '';
    }
}

if (!function_exists('wp_attachment_is_image')) {
    function wp_attachment_is_image($post_id) {
        $mime = get_post_mime_type($post_id);
        return in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true);
    }
}

if (!function_exists('get_post_meta')) {
    function get_post_meta($post_id, $key = '', $single = false) {
        return $GLOBALS['rmm_test_post_meta'][(int) $post_id][$key] ?? ($single ? '' : []);
    }
}

if (!function_exists('update_post_meta')) {
    function update_post_meta($post_id, $key, $value) {
        $GLOBALS['rmm_test_post_meta'][(int) $post_id][$key] = $value;
        return true;
    }
}

if (!function_exists('wc_get_product')) {
    function wc_get_product($product_id) {
        return $GLOBALS['rmm_test_products'][(int) $product_id] ?? false;
    }
}

if (!function_exists('wp_get_post_terms')) {
    function wp_get_post_terms($post_id, $taxonomy) {
        return $GLOBALS['rmm_test_post_terms'][(int) $post_id][$taxonomy] ?? [];
    }
}

if (!function_exists('wp_set_object_terms')) {
    function wp_set_object_terms($object_id, $terms, $taxonomy) {
        $GLOBALS['rmm_test_post_terms'][(int) $object_id][$taxonomy] = $terms;
        return $terms;
    }
}

if (!function_exists('wp_get_attachment_image_url')) {
    function wp_get_attachment_image_url($id, $size = 'thumbnail') {
        return $id ? 'https://example.com/img-' . (int) $id . '.webp' : false;
    }
}

if (!function_exists('wc_placeholder_img_src')) {
    function wc_placeholder_img_src() {
        return 'https://example.com/placeholder.png';
    }
}

if (!function_exists('wp_update_term')) {
    function wp_update_term($term_id, $taxonomy, $args = []) {
        return ['term_id' => (int) $term_id];
    }
}

if (!function_exists('wp_insert_term')) {
    function wp_insert_term($term, $taxonomy, $args = []) {
        return ['term_id' => 77];
    }
}

if (!function_exists('update_term_meta')) {
    function update_term_meta($term_id, $key, $value) {
        $GLOBALS['rmm_test_term_meta'][(int) $term_id][$key] = $value;
        return true;
    }
}

if (!function_exists('get_term')) {
    function get_term($term_id, $taxonomy = '') {
        return (object) [
            'term_id'     => (int) $term_id,
            'name'        => 'Test Term ' . (int) $term_id,
            'slug'        => 'test-term-' . (int) $term_id,
            'description' => '',
            'count'       => 0,
        ];
    }
}

if (!function_exists('wp_check_filetype_and_ext')) {
    function wp_check_filetype_and_ext($file, $filename, $mimes = null) {
        $ext = strtolower(pathinfo((string) $filename, PATHINFO_EXTENSION));
        $map = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'jpe'  => 'image/jpeg',
            'png'  => 'image/png',
            'gif'  => 'image/gif',
            'webp' => 'image/webp',
        ];
        if (!isset($map[$ext])) {
            return ['ext' => false, 'type' => false, 'proper_filename' => false];
        }
        return ['ext' => $ext, 'type' => $map[$ext], 'proper_filename' => false];
    }
}

if (!function_exists('get_option')) {
    function get_option($key, $default = false) {
        return array_key_exists($key, $GLOBALS['rmm_test_options'] ?? []) ? $GLOBALS['rmm_test_options'][$key] : $default;
    }
}

require_once dirname(__DIR__, 2) . '/includes/FrontendDashboard/RestApiController.php';

class MediaUploadSecurityTest extends TestCase {

    private $tempFiles = [];

    protected function setUp(): void {
        $GLOBALS['rmm_test_users']          = [];
        $GLOBALS['rmm_test_current_user_id']= 0;
        $GLOBALS['rmm_test_terms']          = [];
        $GLOBALS['rmm_test_posts']          = [];
        $GLOBALS['rmm_test_products']       = [];
        $GLOBALS['rmm_test_post_meta']      = [];
        $GLOBALS['rmm_test_post_terms']     = [];
        $GLOBALS['rmm_test_term_meta']      = [];
        $GLOBALS['rmm_test_options']        = [];
        $GLOBALS['rmm_test_existing_terms'] = [
            'rmm_branch'  => [10 => true, 20 => true],
            'product_cat' => [5 => true],
        ];
        $GLOBALS['rmm_test_next_product_id']= 2000;
        $this->tempFiles = [];
    }

    protected function tearDown(): void {
        foreach ($this->tempFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $this->tempFiles = [];
    }

    private function setUser($id, array $roles, array $caps, array $branches = []) {
        $GLOBALS['rmm_test_users'][$id]      = new RMM_Test_User($id, $roles, $caps);
        $GLOBALS['rmm_test_current_user_id'] = (int) $id;
        $GLOBALS['rmm_test_terms']           = $branches;
    }

    private function seedAttachment($id, $mime = 'image/webp', $status = 'inherit', $postType = 'attachment', $parentId = 0) {
        $GLOBALS['rmm_test_posts'][(int) $id] = (object) [
            'ID'             => (int) $id,
            'post_type'      => $postType,
            'post_status'    => $status,
            'post_mime_type' => $mime,
            'post_parent'    => (int) $parentId,
            'post_author'    => function_exists('get_current_user_id') ? (int) get_current_user_id() : 0,
        ];
    }

    private function writeTempFile($bytes, $suffix = '.tmp') {
        $dir  = rtrim(sys_get_temp_dir(), "\\/");
        $path = $dir . DIRECTORY_SEPARATOR . uniqid('rmm_media_test_', true) . $suffix;
        if (@file_put_contents($path, $bytes) === false) {
            $path = __DIR__ . DIRECTORY_SEPARATOR . uniqid('rmm_media_test_', true) . $suffix;
            file_put_contents($path, $bytes);
        }
        $this->tempFiles[] = $path;
        return $path;
    }

    private function buildMinimalPngWithDimensions($width, $height) {
        $ihdrData = pack('NNCCCCC', (int) $width, (int) $height, 8, 2, 0, 0, 0);
        $ihdrCrc  = pack('N', crc32('IHDR' . $ihdrData));
        $idatData = "\x78\x9c\x63\x60\x00\x00\x00\x02\x00\x01";
        $idatCrc  = pack('N', crc32('IDAT' . $idatData));
        $iendCrc  = pack('N', crc32('IEND'));

        return "\x89PNG\r\n\x1a\n"
            . pack('N', 13) . 'IHDR' . $ihdrData . $ihdrCrc
            . pack('N', strlen($idatData)) . 'IDAT' . $idatData . $idatCrc
            . pack('N', 0) . 'IEND' . $iendCrc;
    }

    public function test_save_product_validates_featured_and_gallery_attachment_ids() {
        $this->setUser(11, ['restaurant_manager'], ['manage_restaurant_menu', 'upload_files'], [10]);

        $this->seedAttachment(501, 'image/webp');
        $this->seedAttachment(502, 'image/jpeg');
        $this->seedAttachment(503, 'image/svg+xml');
        $this->seedAttachment(504, 'application/pdf');
        $this->seedAttachment(505, 'image/png', 'trash');
        $this->seedAttachment(506, '', 'publish', 'shop_order');

        // Product belonging strictly to branch 20 with attachment 507 attached to it
        $GLOBALS['rmm_test_posts'][900] = (object) [
            'ID'          => 900,
            'post_type'   => 'product',
            'post_status' => 'publish',
        ];
        $GLOBALS['rmm_test_products'][900] = new WC_Product_Simple();
        $GLOBALS['rmm_test_products'][900]->id = 900;
        $GLOBALS['rmm_test_post_meta'][900]['_rmm_branches'] = [20];
        $this->seedAttachment(507, 'image/png', 'inherit', 'attachment', 900);
        // An unattached image uploaded by another user must not be reusable by this branch manager.
        $this->seedAttachment(508, 'image/png');
        $GLOBALS['rmm_test_posts'][508]->post_author = 22;

        $controller = new RestApiController();
        $baseParams = [
            'name'          => 'Test Dish',
            'regular_price' => 150000,
            'stock_status'  => 'instock',
            'branches'      => [10],
        ];

        // Non-existent image_id
        $res = $controller->save_product(new WP_REST_Request(array_merge($baseParams, ['image_id' => 99999])));
        $this->assertInstanceOf(WP_Error::class, $res);
        $this->assertSame('rmm_invalid_attachment', $res->get_error_code());

        // Non-attachment post (shop_order)
        $res = $controller->save_product(new WP_REST_Request(array_merge($baseParams, ['image_id' => 506])));
        $this->assertInstanceOf(WP_Error::class, $res);
        $this->assertSame('rmm_invalid_attachment', $res->get_error_code());

        // SVG attachment rejected
        $res = $controller->save_product(new WP_REST_Request(array_merge($baseParams, ['image_id' => 503])));
        $this->assertInstanceOf(WP_Error::class, $res);
        $this->assertSame('rmm_invalid_attachment_type', $res->get_error_code());

        // Trashed attachment rejected
        $res = $controller->save_product(new WP_REST_Request(array_merge($baseParams, ['image_id' => 505])));
        $this->assertInstanceOf(WP_Error::class, $res);
        $this->assertSame('rmm_invalid_attachment', $res->get_error_code());

        // Invalid attachment inside gallery_ids rejected before saving product
        $res = $controller->save_product(new WP_REST_Request(array_merge($baseParams, [
            'image_id'    => 501,
            'gallery_ids' => [502, 504],
        ])));
        $this->assertInstanceOf(WP_Error::class, $res);
        $this->assertSame('rmm_invalid_attachment_type', $res->get_error_code());
        $this->assertCount(1, $GLOBALS['rmm_test_products'], 'Product must not be created when gallery validation fails.');

        // Attachment parented to another branch's inaccessible product rejected (403)
        $res = $controller->save_product(new WP_REST_Request(array_merge($baseParams, [
            'image_id' => 507,
        ])));
        $this->assertInstanceOf(WP_Error::class, $res);
        $this->assertSame('rmm_forbidden_attachment', $res->get_error_code());
        $this->assertSame(403, $res->get_error_data()['status']);

        // Unattached media owned by another user is forbidden even when it is a valid image.
        $foreign = $controller->save_product(new WP_REST_Request(array_merge($baseParams, [
            'image_id' => 508,
        ])));
        $this->assertInstanceOf(WP_Error::class, $foreign);
        $this->assertSame('rmm_forbidden_attachment', $foreign->get_error_code());
        $this->assertSame(403, $foreign->get_error_data()['status']);

        // Valid featured and gallery image attachments succeed and deduplicate
        $ok = $controller->save_product(new WP_REST_Request(array_merge($baseParams, [
            'image_id'    => 501,
            'gallery_ids' => [502, 502, 0],
        ])));
        $this->assertIsArray($ok);
        $this->assertTrue($ok['success']);
        $savedId = $ok['product_id'];
        $this->assertSame(501, $GLOBALS['rmm_test_products'][$savedId]->get_image_id());
        $this->assertSame([502], $GLOBALS['rmm_test_products'][$savedId]->get_gallery_image_ids());
    }

    public function test_save_category_validates_thumbnail_attachment_id() {
        $this->setUser(1, ['administrator'], ['manage_options'], [10, 20]);
        $this->seedAttachment(601, 'image/png');
        $this->seedAttachment(602, 'application/pdf');

        $controller = new RestApiController();

        $bad = $controller->save_category(new WP_REST_Request([
            'name'         => 'Desserts',
            'thumbnail_id' => 602,
        ]));
        $this->assertInstanceOf(WP_Error::class, $bad);

        $good = $controller->save_category(new WP_REST_Request([
            'name'         => 'Desserts',
            'thumbnail_id' => 601,
        ]));
        $this->assertIsArray($good);
        $this->assertTrue($good['success']);
    }

    public function test_upload_validation_rejects_invalid_mime_extension_corrupt_and_oversized_inputs_before_gd() {
        // 1. Empty file rejected
        $emptyPath = $this->writeTempFile('', '.png');
        $res = RestApiController::validate_uploaded_image_file([
            'name'     => 'empty.png',
            'tmp_name' => $emptyPath,
            'size'     => 0,
            'error'    => UPLOAD_ERR_OK,
        ]);
        $this->assertInstanceOf(WP_Error::class, $res);
        $this->assertSame('rmm_invalid_image', $res->get_error_code());

        // 2. PHP/HTML payload disguised as .jpg rejected before GD
        $phpPayload = $this->writeTempFile("<?php echo 'hack'; ?>", '.jpg');
        $res = RestApiController::validate_uploaded_image_file([
            'name'     => 'evil.jpg',
            'tmp_name' => $phpPayload,
            'size'     => 21,
            'error'    => UPLOAD_ERR_OK,
        ]);
        $this->assertInstanceOf(WP_Error::class, $res);

        // 3. Valid PNG header but filename has disallowed .php extension
        $validPng = $this->buildMinimalPngWithDimensions(64, 64);
        $pngAsPhp = $this->writeTempFile($validPng, '.php');
        $res = RestApiController::validate_uploaded_image_file([
            'name'     => 'payload.php',
            'tmp_name' => $pngAsPhp,
            'size'     => strlen($validPng),
            'error'    => UPLOAD_ERR_OK,
        ]);
        $this->assertInstanceOf(WP_Error::class, $res);
        $this->assertSame('rmm_invalid_image_type', $res->get_error_code());

        // 4. Real file size exceeds max_size_kb even when $_FILES['size'] is forged smaller
        $largePng = $this->writeTempFile($validPng . str_repeat("\x00", 4096), '.png');
        $res = RestApiController::validate_uploaded_image_file([
            'name'     => 'spoof-size.png',
            'tmp_name' => $largePng,
            'size'     => 100, // forged smaller than 2KB limit while actual size > 2KB
            'error'    => UPLOAD_ERR_OK,
        ], 2);
        $this->assertInstanceOf(WP_Error::class, $res);
        $this->assertSame('rmm_file_too_large', $res->get_error_code());

        // 5. Excessive pixel dimensions (> 8000px or > 40MP) rejected before GD
        $widePng = $this->writeTempFile($this->buildMinimalPngWithDimensions(8500, 100), '.png');
        $res = RestApiController::validate_uploaded_image_file([
            'name'     => 'too-wide.png',
            'tmp_name' => $widePng,
            'size'     => filesize($widePng),
            'error'    => UPLOAD_ERR_OK,
        ], 3072, 1200, 1200, -1, 0);
        $this->assertInstanceOf(WP_Error::class, $res);
        $this->assertSame('rmm_image_too_large', $res->get_error_code());

        $megaPng = $this->writeTempFile($this->buildMinimalPngWithDimensions(7000, 7000), '.png');
        $res = RestApiController::validate_uploaded_image_file([
            'name'     => 'pixel-bomb.png',
            'tmp_name' => $megaPng,
            'size'     => filesize($megaPng),
            'error'    => UPLOAD_ERR_OK,
        ], 3072, 1200, 1200, -1, 0);
        $this->assertInstanceOf(WP_Error::class, $res);
        $this->assertSame('rmm_image_too_large', $res->get_error_code());
    }

    public function test_upload_validation_enforces_dynamic_runtime_memory_budget() {
        $this->assertSame(134217728, RestApiController::parse_memory_limit_bytes('128M'));
        $this->assertSame(1073741824, RestApiController::parse_memory_limit_bytes('1G'));
        $this->assertSame(-1, RestApiController::parse_memory_limit_bytes('-1'));

        // 4000x4000 PNG (16 MP: within 8000px and 40MP caps)
        $midLargePng = $this->writeTempFile($this->buildMinimalPngWithDimensions(4000, 4000), '.png');
        $file = [
            'name'     => 'menu-hi-res.png',
            'tmp_name' => $midLargePng,
            'size'     => filesize($midLargePng),
            'error'    => UPLOAD_ERR_OK,
        ];

        // On a constrained 64M runtime with 40M already allocated (~11M usable): must fail BEFORE GD
        $tight = RestApiController::validate_uploaded_image_file(
            $file,
            3072,
            1200,
            1200,
            64 * 1024 * 1024,
            40 * 1024 * 1024
        );
        $this->assertInstanceOf(WP_Error::class, $tight);
        $this->assertSame('rmm_image_memory_limit', $tight->get_error_code());

        // On a 512M runtime with 40M allocated: same image fits safely within memory budget
        $ample = RestApiController::validate_uploaded_image_file(
            $file,
            3072,
            1200,
            1200,
            512 * 1024 * 1024,
            40 * 1024 * 1024
        );
        $this->assertIsArray($ample);
        $this->assertSame('image/png', $ample['mime']);
        $this->assertSame(4000, $ample['width']);
        $this->assertSame(1200, $ample['dst_width']);
    }

    public function test_upload_validation_preserves_all_allowed_image_formats() {
        $samples = [
            'photo.jpg'  => [
                'mime'  => 'image/jpeg',
                'bytes' => base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA='),
            ],
            'photo.png'  => [
                'mime'  => 'image/png',
                'bytes' => $this->buildMinimalPngWithDimensions(10, 10),
            ],
            'photo.gif'  => [
                'mime'  => 'image/gif',
                'bytes' => base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'),
            ],
            'photo.webp' => [
                'mime'  => 'image/webp',
                'bytes' => base64_decode('UklGRiQAAABXRUJQVlA4IBgAAAAwAQCdASoBAAEAAwA0JaQAA3AA/vuUAAA='),
            ],
        ];

        foreach ($samples as $filename => $sample) {
            $ext  = '.' . pathinfo($filename, PATHINFO_EXTENSION);
            $path = $this->writeTempFile($sample['bytes'], $ext);

            $result = RestApiController::validate_uploaded_image_file([
                'name'     => $filename,
                'tmp_name' => $path,
                'size'     => strlen($sample['bytes']),
                'error'    => UPLOAD_ERR_OK,
            ], 3072, 1200, 1200, 512 * 1024 * 1024, 32 * 1024 * 1024);

            $this->assertIsArray($result, "Expected {$filename} to pass validation cleanly.");
            $this->assertSame($sample['mime'], $result['mime']);
        }
    }
}
