<?php
// Cach chay (trong thu muc shoplaravel):  php bai1.php D:\eshopper

if (!is_file('artisan')) exit("Loi: hay chay trong thu muc shoplaravel\n");
$src = rtrim($argv[1] ?? '', "\\/");
if ($src === '' || !is_dir($src)) exit("Loi: khong thay thu muc giao dien\n");

// Tim thu muc chua index.html (file zip giai nen hay long them 1-2 cap)
foreach (['', '/*', '/*/*'] as $cap) {
    $found = glob($src . $cap . '/index.html');
    if ($found) break;
}
if (!$found) exit("Loi: khong thay index.html trong $src\n");
$src = dirname($found[0]);

function chep($from, $to) {
    if (!is_dir($to)) mkdir($to, 0777, true);
    foreach (array_diff(scandir($from), ['.', '..']) as $f) {
        is_dir("$from/$f") ? chep("$from/$f", "$to/$f") : copy("$from/$f", "$to/$f");
    }
}

$html = str_replace("\r\n", "\n", file_get_contents("$src/index.html"));

function vitri($html, $moc, $tu = 0) {
    $p = strpos($html, $moc, $tu);
    if ($p === false) exit("Loi: index.html khong dung mau, thieu: $moc\n");
    return $p;
}
function khoi($html, $dau, $cuoi) {
    $a = vitri($html, $dau);
    $b = vitri($html, $cuoi, $a) + strlen($cuoi);
    return substr($html, $a, $b - $a);
}
function sua($s) {
    $s = preg_replace('#(src|href)="images/([^"]*)"#', '$1="{{ asset(\'frontend/images/$2\') }}"', $s);
    $links = ['index.html' => '/', 'shop.html' => '/product', 'blog.html' => '/news', 'contact-us.html' => '/contact'];
    foreach ($links as $file => $url) {
        $s = str_replace("href=\"$file\"", "href=\"{{ url('$url') }}\"", $s);
    }
    return $s . "\n";
}

// Cat 5 phan
$top    = khoi($html, '<header id="header">', '</header>');
$slide  = khoi($html, '<section id="slider">', '</section>');
$footer = khoi($html, '<footer id="footer">', '</footer>');

$a = vitri($html, '<div class="left-sidebar">');
$b = vitri($html, 'padding-right', $a);
$b = strrpos(substr($html, 0, $b), '<div');
$sidebar = rtrim(substr($html, $a, $b - $a));
$sidebar = substr($sidebar, 0, strrpos($sidebar, '</div>'));   // bo the dong cua col-sm-3

$content = khoi($html, '<div class="features_items">', '<!--/recommended_items-->');

$css = '';
foreach (['bootstrap.min', 'font-awesome.min', 'prettyPhoto', 'price-range', 'animate', 'main', 'responsive'] as $f) {
    $css .= "    <link href=\"{{ asset('frontend/css/$f.css') }}\" rel=\"stylesheet\">\n";
}
$js = '';
foreach (['jquery', 'bootstrap.min', 'jquery.scrollUp.min', 'price-range', 'jquery.prettyPhoto', 'main'] as $f) {
    $js .= "    <script src=\"{{ asset('frontend/js/$f.js') }}\"></script>\n";
}

$layout = <<<BLADE
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'E-Shopper')</title>
$css</head>
<body>
    @include('elements.top')
    @if (request()->is('/'))
        @include('elements.slide')
    @endif

    <section>
        <div class="container">
            <div class="row">
                <div class="col-sm-3">
                    @include('elements.sidebar')
                </div>
                <div class="col-sm-9 padding-right">
                    @yield('content')
                </div>
            </div>
        </div>
    </section>

    @include('elements.footer')

$js</body>
</html>

BLADE;

function trang($title, $body) {
    return "@extends('layout')\n@section('title', '$title')\n@section('content')\n$body\n@endsection\n";
}

$files = [
    'layout'           => $layout,
    'elements/top'     => sua($top),
    'elements/slide'   => sua($slide),
    'elements/sidebar' => sua($sidebar),
    'elements/footer'  => sua($footer),
    'pages/home'       => trang('Trang chủ', sua($content)),
    'pages/product'    => trang('Sản phẩm', '<h3>Đây là trang sản phẩm</h3>'),
    'pages/news'       => trang('Tin tức', '<h3>Đây là trang tin tức</h3>'),
    'pages/contact'    => trang('Liên hệ', "<h3>Trang liên hệ</h3>\n<p>Nội dung trang liên hệ!</p>"),
];
foreach (['elements', 'pages'] as $d) {
    if (!is_dir("resources/views/$d")) mkdir("resources/views/$d", 0777, true);
}
foreach ($files as $name => $code) {
    file_put_contents("resources/views/$name.blade.php", $code);
}

foreach (['css', 'js', 'images', 'fonts'] as $d) {
    if (is_dir("$src/$d")) chep("$src/$d", "public/frontend/$d");
}

$routes = "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\n";
foreach (['/' => 'home', '/product' => 'product', '/news' => 'news', '/contact' => 'contact'] as $url => $view) {
    $routes .= "Route::get('$url', function () {\n    return view('pages.$view');\n});\n\n";
}
file_put_contents('routes/web.php', $routes);

echo "XONG BAI 1! Mo http://127.0.0.1:8000\n";
