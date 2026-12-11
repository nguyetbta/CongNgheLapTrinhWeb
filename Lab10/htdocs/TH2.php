<?php
// Cach chay (trong thu muc shoplaravel):  php bai2.php D:\admin

if (!is_file('artisan')) exit("Loi: hay chay trong thu muc shoplaravel\n");
$src = rtrim($argv[1] ?? '', "\\/");
if ($src === '' || !is_dir($src)) exit("Loi: khong thay thu muc giao dien\n");

foreach (['', '/*', '/*/*', '/*/*/*'] as $cap) {
    $found = glob($src . $cap . '/login.html');
    if ($found) break;
}
if (!$found) exit("Loi: khong thay login.html trong $src (da giai nen chua?)\n");
$src = dirname($found[0]);
if (!is_file("$src/index.html")) exit("Loi: khong thay index.html trong $src\n");

function chep($from, $to) {
    if (!is_dir($to)) mkdir($to, 0777, true);
    foreach (array_diff(scandir($from), ['.', '..']) as $f) {
        is_dir("$from/$f") ? chep("$from/$f", "$to/$f") : copy("$from/$f", "$to/$f");
    }
}
function doc($file) {
    return str_replace("\r\n", "\n", file_get_contents($file));
}
function vitri($html, $moc, $tu = 0) {
    $p = strpos($html, $moc, $tu);
    if ($p === false) exit("Loi: giao dien khong dung mau, thieu: $moc\n");
    return $p;
}
function duongdan($s) {
    $s = preg_replace('#(src|href)=(["\'])(css|js|images|fonts)/([^"\']+)\2#', '$1="{{ asset(\'backend/$3/$4\') }}"', $s);
    $s = str_replace('href="index.html"', 'href="{{ url(\'/dashboard\') }}"', $s);
    return str_replace('href="login.html"', 'href="{{ url(\'/admin\') }}"', $s);
}

// 1. Trang dang nhap
$login = duongdan(doc("$src/login.html"));
$login = str_replace(
    ['Sign In Now', 'value="Sign In"', 'placeholder="E-MAIL"', 'placeholder="PASSWORD"', 'Remember Me', 'Forgot Password?'],
    ['Đăng nhập quản trị', 'value="Đăng nhập"', 'placeholder="Nhập E-MAIL"', 'placeholder="Nhập PASSWORD"', 'Ghi nhớ', 'Quên mật khẩu?'],
    $login
);

// 2. Layout admin
$html = doc("$src/index.html");

// bo cum thong bao (notify-row)
$a = strpos($html, 'notify-row');
$b = strpos($html, '<div class="top-nav');
if ($a !== false && $b !== false && $a < $b) {
    $a = strrpos(substr($html, 0, $a), '<');
    $html = substr($html, 0, $a) . substr($html, $b);
}

// thay noi dung chinh bang @yield
$a = vitri($html, '<section class="wrapper">', vitri($html, 'id="main-content"'));
$b = vitri($html, '<!-- footer -->', $a);
$html = substr($html, 0, $a)
      . "<section class=\"wrapper\">\n    @yield('admin_content')\n</section>\n"
      . substr($html, $b);

// menu ben trai theo de
$menu = <<<'MENU'
<ul class="sidebar-menu" id="nav-accordion">
    <li>
        <a class="active" href="index.html"><i class="fa fa-dashboard"></i><span>Tổng quan</span></a>
    </li>
    <li class="sub-menu">
        <a href="javascript:;"><i class="fa fa-book"></i><span>Danh mục sản phẩm</span></a>
        <ul class="sub">
            <li><a href="#">Thêm danh mục</a></li>
            <li><a href="#">Liệt kê danh mục</a></li>
        </ul>
    </li>
    <li>
        <a href="login.html"><i class="fa fa-user"></i><span>Đăng nhập</span></a>
    </li>
</ul>
</div>

MENU;
$a = vitri($html, '<ul class="sidebar-menu"');
$b = vitri($html, '<!-- sidebar menu end', $a);
$html = substr($html, 0, $a) . $menu . substr($html, $b);

// bo script bieu do va lich (noi dung da xoa nen khong dung nua)
$html = preg_replace_callback('#<script\b[^>]*>.*?</script>#s', function ($m) {
    return preg_match('#Morris\.Area|\.monthly\(|js/monthly\.js#', $m[0]) ? '' : $m[0];
}, $html);

$html = str_replace('John Doe', 'Admin', $html);
$html = preg_replace('#(class="logo">)\s*[^<]*(</a>)#', '$1 ADMIN $2', $html);
$layout = duongdan($html);

// 3. Ghi file
if (!is_dir('resources/views/admin')) mkdir('resources/views/admin', 0777, true);
if (!is_dir('app/Http/Controllers')) mkdir('app/Http/Controllers', 0777, true);

file_put_contents('resources/views/admin_login.blade.php', $login);
file_put_contents('resources/views/admin_layout.blade.php', $layout);
file_put_contents('resources/views/admin/dashboard.blade.php',
    "@extends('admin_layout')\n@section('admin_content')\n<h3>Chào mừng bạn đến với trang Admin</h3>\n@endsection\n");

file_put_contents('app/Http/Controllers/AdminController.php', <<<'PHP'
<?php

namespace App\Http\Controllers;

class AdminController extends Controller
{
    public function index()
    {
        return view('admin_login');
    }

    public function show_dashboard()
    {
        return view('admin.dashboard');
    }
}

PHP);

foreach (['css', 'js', 'images', 'fonts'] as $d) {
    if (is_dir("$src/$d")) chep("$src/$d", "public/backend/$d");
}

// Them route, giu nguyen route bai 1
if (strpos(file_get_contents('routes/web.php'), 'AdminController') === false) {
    file_put_contents('routes/web.php', <<<'PHP'

// backend
Route::get('/admin', [\App\Http\Controllers\AdminController::class, 'index']);
Route::get('/dashboard', [\App\Http\Controllers\AdminController::class, 'show_dashboard']);

PHP, FILE_APPEND);
}

echo "XONG BAI 2! Mo http://127.0.0.1:8000/admin\n";
