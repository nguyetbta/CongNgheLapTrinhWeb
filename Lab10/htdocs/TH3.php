<?php
// Cach chay (trong thu muc shoplaravel):  php bai3.php
// Nho Start MySQL trong XAMPP truoc.

if (!is_file('artisan')) exit("Loi: hay chay trong thu muc shoplaravel\n");
$loginFile  = 'resources/views/admin_login.blade.php';
$layoutFile = 'resources/views/admin_layout.blade.php';
if (!is_file($loginFile) || !is_file($layoutFile)) exit("Loi: chua lam bai 2\n");

// [DB1] Tao database laravel
try {
    $pdo = new PDO('mysql:host=127.0.0.1;port=3306', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('CREATE DATABASE IF NOT EXISTS laravel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
} catch (PDOException $e) {
    exit("Loi MySQL (da bam Start MySQL trong XAMPP chua?): " . $e->getMessage() . "\n");
}
// [/DB1]

// Buoc 1: sua .env
$env = file_get_contents('.env');
$cauhinh = ['DB_CONNECTION' => 'mysql', 'DB_HOST' => '127.0.0.1', 'DB_PORT' => '3306',
            'DB_DATABASE' => 'laravel', 'DB_USERNAME' => 'root', 'DB_PASSWORD' => ''];
foreach ($cauhinh as $k => $v) {
    $env = preg_replace("/^[# ]*$k=[^\r\n]*/m", "$k=$v", $env, 1, $n);
    if (!$n) $env .= "\n$k=$v";
}
file_put_contents('.env', $env);

// Buoc 2-3: migration tbl_admin
if (!glob('database/migrations/*_create_tbl_admin_table.php')) {
    file_put_contents('database/migrations/2026_12_09_000000_create_tbl_admin_table.php', <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_admin', function (Blueprint $table) {
            $table->increments('admin_id');
            $table->string('admin_email');
            $table->string('admin_password');
            $table->string('admin_name');
            $table->string('admin_phone');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_admin');
    }
};

PHP);
}

// Buoc 9-17: controller
file_put_contents('app/Http/Controllers/AdminController.php', <<<'PHP'
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Session;

class AdminController extends Controller
{
    // Chua dang nhap thi day ve trang /admin
    public function AuthLogin()
    {
        if (!Session::get('admin_id')) {
            abort(Redirect::to('/admin'));
        }
    }

    public function index()
    {
        return view('admin_login');
    }

    public function show_dashboard()
    {
        $this->AuthLogin();
        return view('admin.dashboard');
    }

    public function dashboard(Request $request)
    {
        $result = DB::table('tbl_admin')
            ->where('admin_email', $request->admin_email)
            ->where('admin_password', md5($request->admin_password))
            ->first();

        if ($result) {
            $request->session()->regenerate();
            Session::put('admin_name', $result->admin_name);
            Session::put('admin_id', $result->admin_id);
            return Redirect::to('/dashboard');
        }

        Session::put('message', 'Mật khẩu hoặc email không đúng, nhập lại nhé');
        return Redirect::to('/admin');
    }

    public function logout()
    {
        Session::put('admin_name', null);
        Session::put('admin_id', null);
        return Redirect::to('/admin');
    }
}

PHP);

// Route
if (strpos(file_get_contents('routes/web.php'), '/admin-dashboard') === false) {
    file_put_contents('routes/web.php', <<<'PHP'

Route::post('/admin-dashboard', [\App\Http\Controllers\AdminController::class, 'dashboard']);
Route::get('/logout', [\App\Http\Controllers\AdminController::class, 'logout']);

PHP, FILE_APPEND);
}

// Buoc 8 + 11: form dang nhap
$login = file_get_contents($loginFile);
if (strpos($login, '/admin-dashboard') === false) {
    $login = preg_replace('#<form\b[^>]*>#i', "<form action=\"{{ url('/admin-dashboard') }}\" method=\"post\">\n\t\t@csrf", $login, 1);
    $login = preg_replace('#name="email"#i', 'name="admin_email"', $login);
    $login = preg_replace('#name="password"#i', 'name="admin_password"', $login);
    $thongbao = "\n\t@if (Session::get('message'))\n\t\t<span class=\"text-alert\">{{ Session::pull('message') }}</span>\n\t@endif";
    $login = preg_replace_callback('#</h2>#i', fn ($m) => $m[0] . $thongbao, $login, 1);
    file_put_contents($loginFile, $login);
}
foreach (['/admin-dashboard', 'name="admin_email"', 'name="admin_password"'] as $can) {
    if (strpos($login, $can) === false) echo "CANH BAO: form dang nhap thieu $can - chup gui Claude\n";
}

// Buoc 12: css thong bao loi
$css = 'public/backend/css/style.css';
if (strpos(file_get_contents($css), 'span.text-alert') === false) {
    file_put_contents($css, "\nspan.text-alert { display: block; width: 100%; text-align: center; color: red; font-size: 17px; font-weight: bold; }\n", FILE_APPEND);
}

// Buoc 13 + 16: ten nguoi dung va nut dang xuat
$layout = file_get_contents($layoutFile);
$layout = preg_replace_callback('#(<span class="username">).*?(</span>)#s',
    fn ($m) => $m[1] . "{{ Session::get('admin_name') }}" . $m[2], $layout);
$layout = preg_replace_callback('#<a href="[^"]*"([^>]*)>\s*<i class="\s*fa fa-key"></i>[^<]*</a>#',
    fn ($m) => "<a href=\"{{ url('/logout') }}\"><i class=\"fa fa-key\"></i> Đăng xuất</a>", $layout);
file_put_contents($layoutFile, $layout);
if (strpos($layout, '/logout') === false) echo "CANH BAO: chua gan duoc nut Dang xuat - chup gui Claude\n";

// [DB2] Buoc 7: tao bang va them tai khoan
$php = '"' . PHP_BINARY . '"';
passthru("$php artisan config:clear");
passthru("$php artisan migrate --force", $loi);
if ($loi) exit("Loi migrate - chup man hinh gui Claude\n");

$co = $pdo->query("SELECT COUNT(*) FROM laravel.tbl_admin WHERE admin_email = 'admin@gmail.com'")->fetchColumn();
if (!$co) {
    $pdo->prepare('INSERT INTO laravel.tbl_admin (admin_email, admin_password, admin_name, admin_phone) VALUES (?, ?, ?, ?)')
        ->execute(['admin@gmail.com', md5('123456'), 'Rea', '0900000000']);
}
// [/DB2]

echo "XONG BAI 3! Dang nhap: admin@gmail.com / 123456\n";
