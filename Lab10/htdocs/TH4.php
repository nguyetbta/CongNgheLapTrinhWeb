<?php
// Cach chay (trong thu muc shoplaravel):  php bai4.php
// Nho Start MySQL trong XAMPP truoc.

if (!is_file('artisan')) exit("Loi: hay chay trong thu muc shoplaravel\n");
$layoutFile = 'resources/views/admin_layout.blade.php';
if (!is_file($layoutFile)) exit("Loi: chua lam bai 2\n");

// Migration bang danh muc
if (!glob('database/migrations/*_create_tbl_category_product*.php')) {
    file_put_contents('database/migrations/2026_12_09_000001_create_tbl_category_product_table.php', <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_category_product', function (Blueprint $table) {
            $table->increments('category_id');
            $table->string('category_product_keywords');
            $table->string('category_name');
            $table->string('slug_category_product');
            $table->text('category_desc');
            $table->integer('category_status');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_category_product');
    }
};

PHP);
}

file_put_contents('app/Http/Controllers/CategoryProduct.php', <<<'PHP'
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class CategoryProduct extends Controller
{
    public function AuthLogin()
    {
        if (!Session::get('admin_id')) {
            abort(Redirect::to('/admin'));
        }
    }

    public function add_category_product()
    {
        $this->AuthLogin();
        return view('admin.add_category_product');
    }

    public function all_category_product()
    {
        $this->AuthLogin();
        $all_category_product = DB::table('tbl_category_product')->get();
        return view('admin.all_category_product')->with('all_category_product', $all_category_product);
    }

    public function save_category_product(Request $request)
    {
        $this->AuthLogin();

        $data = array();
        $data['category_name'] = (string) $request->category_product_name;
        $data['slug_category_product'] = $request->slug_category_product ?: Str::slug($data['category_name']);
        $data['category_desc'] = (string) $request->category_product_desc;
        $data['category_product_keywords'] = (string) $request->category_product_keywords;
        $data['category_status'] = (int) $request->category_product_status;
        $data['created_at'] = now();

        DB::table('tbl_category_product')->insert($data);
        Session::put('message', 'Thêm danh mục sản phẩm thành công');
        return Redirect::to('/add-category-product');
    }
}

PHP);

if (!is_dir('resources/views/admin')) mkdir('resources/views/admin', 0777, true);

file_put_contents('resources/views/admin/add_category_product.blade.php', <<<'BLADE'
@extends('admin_layout')
@section('admin_content')
<div class="row">
    <div class="col-lg-12">
        <section class="panel">
            <header class="panel-heading">Thêm danh mục sản phẩm</header>
            <div class="panel-body">
                @if (Session::get('message'))
                    <span class="text-alert">{{ Session::pull('message') }}</span>
                @endif
                <div class="position-center">
                    <form role="form" action="{{ url('/save-category-product') }}" method="post">
                        @csrf
                        <div class="form-group">
                            <label>Tên danh mục</label>
                            <input type="text" name="category_product_name" class="form-control" placeholder="Tên danh mục" required>
                        </div>
                        <div class="form-group">
                            <label>Slug</label>
                            <input type="text" name="slug_category_product" class="form-control" placeholder="Để trống sẽ tự tạo">
                        </div>
                        <div class="form-group">
                            <label>Mô tả danh mục</label>
                            <textarea style="resize: none" rows="5" class="form-control" name="category_product_desc" placeholder="Mô tả danh mục"></textarea>
                        </div>
                        <div class="form-group">
                            <label>Từ khóa danh mục</label>
                            <textarea style="resize: none" rows="3" class="form-control" name="category_product_keywords" placeholder="Từ khóa danh mục"></textarea>
                        </div>
                        <div class="form-group">
                            <label>Hiển thị</label>
                            <select name="category_product_status" class="form-control input-sm m-bot15">
                                <option value="1">Hiển thị</option>
                                <option value="0">Ẩn</option>
                            </select>
                        </div>
                        <button type="submit" name="add_category_product" class="btn btn-info">Thêm danh mục</button>
                    </form>
                </div>
            </div>
        </section>
    </div>
</div>
@endsection

BLADE);

file_put_contents('resources/views/admin/all_category_product.blade.php', <<<'BLADE'
@extends('admin_layout')
@section('admin_content')
<div class="table-agile-info">
    <div class="panel panel-default">
        <div class="panel-heading">Liệt kê danh mục sản phẩm</div>
        <div class="table-responsive">
            @if (Session::get('message'))
                <span class="text-alert">{{ Session::pull('message') }}</span>
            @endif
            <table class="table table-striped b-t b-light">
                <thead>
                    <tr>
                        <th style="width:20px;"><input type="checkbox"></th>
                        <th>Tên danh mục</th>
                        <th>Slug</th>
                        <th>Hiển thị</th>
                        <th style="width:60px;"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($all_category_product as $key => $cate_pro)
                    <tr>
                        <td><input type="checkbox" name="post[]"></td>
                        <td>{{ $cate_pro->category_name }}</td>
                        <td>{{ $cate_pro->slug_category_product }}</td>
                        <td>
                            @if ($cate_pro->category_status == 1)
                                <a href="#"><span class="fa-thumb-styling fa fa-thumbs-up"></span></a>
                            @else
                                <a href="#"><span class="fa-thumb-styling fa fa-thumbs-down"></span></a>
                            @endif
                        </td>
                        <td>
                            <a href="#"><i class="fa fa-pencil-square-o text-success"></i></a>
                            <a href="#"><i class="fa fa-times text-danger"></i></a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <footer class="panel-footer">
            <small class="text-muted">Có {{ count($all_category_product) }} danh mục</small>
        </footer>
    </div>
</div>
@endsection

BLADE);

// Menu ben trai
$layout = file_get_contents($layoutFile);
$layout = preg_replace('#<li><a href="[^"]*">Thêm danh mục[^<]*</a></li>#u',
    '<li><a href="{{ url(\'/add-category-product\') }}">Thêm danh mục sản phẩm</a></li>', $layout);
$layout = preg_replace('#<li><a href="[^"]*">(Liệt kê|Liệt kê) danh mục[^<]*</a></li>#u',
    '<li><a href="{{ url(\'/all-category-product\') }}">Liệt kê danh mục sản phẩm</a></li>', $layout);
file_put_contents($layoutFile, $layout);
if (strpos($layout, '/all-category-product') === false) echo "CANH BAO: chua gan duoc menu - chup gui Claude\n";

if (strpos(file_get_contents('routes/web.php'), 'save-category-product') === false) {
    file_put_contents('routes/web.php', <<<'PHP'

// Category Product
Route::get('/add-category-product', [\App\Http\Controllers\CategoryProduct::class, 'add_category_product']);
Route::get('/all-category-product', [\App\Http\Controllers\CategoryProduct::class, 'all_category_product']);
Route::post('/save-category-product', [\App\Http\Controllers\CategoryProduct::class, 'save_category_product']);

PHP, FILE_APPEND);
}

// [DB] tao bang
passthru('"' . PHP_BINARY . '" artisan migrate --force', $loi);
if ($loi) exit("Loi migrate (da Start MySQL chua?) - chup man hinh gui Claude\n");
// [/DB]

echo "XONG BAI 4! Dang nhap roi bam menu Danh muc san pham\n";
