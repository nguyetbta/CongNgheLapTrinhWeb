<?php
// Cach chay (trong thu muc shoplaravel):  php bai6.php
// Nho Start MySQL trong XAMPP truoc.

if (!is_file('artisan')) exit("Loi: hay chay trong thu muc shoplaravel\n");
$layoutFile = 'resources/views/admin_layout.blade.php';
if (!is_file($layoutFile)) exit("Loi: chua lam bai 2\n");
foreach (['app/Models', 'resources/views/admin', 'database/migrations'] as $d) {
    if (!is_dir($d)) mkdir($d, 0777, true);
}

// Migration tbl_brand
if (!glob('database/migrations/*_create_tbl_brand*.php')) {
    file_put_contents('database/migrations/2026_12_09_000002_create_tbl_brand_table.php', <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_brand', function (Blueprint $table) {
            $table->increments('brand_id');
            $table->string('brand_name');
            $table->string('brand_slug');
            $table->text('brand_desc');
            $table->integer('brand_status');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_brand');
    }
};

PHP);
}

// Model Brand
file_put_contents('app/Models/Brand.php', <<<'PHP'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    public $timestamps = false;
    protected $fillable = ['brand_name', 'brand_slug', 'brand_desc', 'brand_status'];
    protected $primaryKey = 'brand_id';
    protected $table = 'tbl_brand';
}

PHP);

file_put_contents('app/Http/Controllers/BrandProduct.php', <<<'PHP'
<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class BrandProduct extends Controller
{
    public function AuthLogin()
    {
        if (!Session::get('admin_id')) {
            abort(Redirect::to('/admin'));
        }
    }

    public function add_brand_product()
    {
        $this->AuthLogin();
        return view('admin.add_brand_product');
    }

    public function all_brand_product()
    {
        $this->AuthLogin();
        $all_brand_product = Brand::orderBy('brand_id', 'DESC')->get();
        return view('admin.all_brand_product')->with('all_brand_product', $all_brand_product);
    }

    public function save_brand_product(Request $request)
    {
        $this->AuthLogin();

        $brand = new Brand();
        $brand->brand_name = (string) $request->brand_product_name;
        $brand->brand_slug = $request->brand_slug ?: Str::slug($brand->brand_name);
        $brand->brand_desc = (string) $request->brand_product_desc;
        $brand->brand_status = (int) $request->brand_product_status;
        $brand->save();

        Session::put('message', 'Thêm thương hiệu sản phẩm thành công');
        return Redirect::to('/add-brand-product');
    }

    // 1 la hien, 0 la an
    public function unactive_brand_product($brand_product_id)
    {
        $this->AuthLogin();
        Brand::where('brand_id', $brand_product_id)->update(['brand_status' => 0]);
        Session::put('message', 'Ẩn thương hiệu sản phẩm thành công');
        return Redirect::to('/all-brand-product');
    }

    public function active_brand_product($brand_product_id)
    {
        $this->AuthLogin();
        Brand::where('brand_id', $brand_product_id)->update(['brand_status' => 1]);
        Session::put('message', 'Kích hoạt thương hiệu sản phẩm thành công');
        return Redirect::to('/all-brand-product');
    }
}

PHP);

file_put_contents('resources/views/admin/add_brand_product.blade.php', <<<'BLADE'
@extends('admin_layout')
@section('admin_content')
<div class="row">
    <div class="col-lg-12">
        <section class="panel">
            <header class="panel-heading">Thêm thương hiệu sản phẩm</header>
            <div class="panel-body">
                @if (Session::get('message'))
                    <span class="text-alert">{{ Session::pull('message') }}</span>
                @endif
                <div class="position-center">
                    <form role="form" action="{{ url('/save-brand-product') }}" method="post">
                        @csrf
                        <div class="form-group">
                            <label>Tên thương hiệu</label>
                            <input type="text" name="brand_product_name" class="form-control" placeholder="Tên thương hiệu" required>
                        </div>
                        <div class="form-group">
                            <label>Slug</label>
                            <input type="text" name="brand_slug" class="form-control" placeholder="Để trống sẽ tự tạo">
                        </div>
                        <div class="form-group">
                            <label>Mô tả thương hiệu</label>
                            <textarea style="resize: none" rows="6" class="form-control" name="brand_product_desc" placeholder="Mô tả thương hiệu"></textarea>
                        </div>
                        <div class="form-group">
                            <label>Hiển thị</label>
                            <select name="brand_product_status" class="form-control input-sm m-bot15">
                                <option value="1">Hiển thị</option>
                                <option value="0">Ẩn</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-info">Thêm thương hiệu</button>
                    </form>
                </div>
            </div>
        </section>
    </div>
</div>
@endsection

BLADE);

file_put_contents('resources/views/admin/all_brand_product.blade.php', <<<'BLADE'
@extends('admin_layout')
@section('admin_content')
<div class="table-agile-info">
    <div class="panel panel-default">
        <div class="panel-heading">Liệt kê thương hiệu sản phẩm</div>
        <div class="table-responsive">
            @if (Session::get('message'))
                <span class="text-alert">{{ Session::pull('message') }}</span>
            @endif
            <table class="table table-striped b-t b-light">
                <thead>
                    <tr>
                        <th style="width:20px;"><input type="checkbox"></th>
                        <th>Tên thương hiệu</th>
                        <th>Brand Slug</th>
                        <th>Hiển thị</th>
                        <th style="width:60px;"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($all_brand_product as $key => $brand_pro)
                    <tr>
                        <td><input type="checkbox" name="post[]"></td>
                        <td>{{ $brand_pro->brand_name }}</td>
                        <td>{{ $brand_pro->brand_slug }}</td>
                        <td>
                            @if ($brand_pro->brand_status == 1)
                                <a href="{{ url('/unactive-brand-product/'.$brand_pro->brand_id) }}"><span class="fa-thumb-styling fa fa-thumbs-up" style="font-size:24px"></span></a>
                            @else
                                <a href="{{ url('/active-brand-product/'.$brand_pro->brand_id) }}"><span class="fa-thumb-styling fa fa-thumbs-down" style="font-size:24px"></span></a>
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
            <small class="text-muted">Có {{ count($all_brand_product) }} thương hiệu</small>
        </footer>
    </div>
</div>
@endsection

BLADE);

// Them menu Thuong hieu ngay tren muc Dang nhap
$layout = file_get_contents($layoutFile);
if (strpos($layout, '/all-brand-product') === false) {
    $menu = <<<'BLADE'
<li class="sub-menu">
        <a href="javascript:;"><i class="fa fa-book"></i><span>Thương hiệu sản phẩm</span></a>
        <ul class="sub">
            <li><a href="{{ url('/add-brand-product') }}">Thêm thương hiệu sản phẩm</a></li>
            <li><a href="{{ url('/all-brand-product') }}">Liệt kê thương hiệu sản phẩm</a></li>
        </ul>
    </li>

BLADE;
    $layout = preg_replace_callback('#<li>\s*<a href="[^"]*"><i class="fa fa-user"></i><span>Đăng nhập</span>#u',
        fn ($m) => $menu . $m[0], $layout, 1, $n);
    if (!$n) echo "CANH BAO: chua gan duoc menu - chup gui Claude\n";
    file_put_contents($layoutFile, $layout);
}

if (strpos(file_get_contents('routes/web.php'), 'save-brand-product') === false) {
    file_put_contents('routes/web.php', <<<'PHP'

// Brand Product
Route::get('/add-brand-product', [\App\Http\Controllers\BrandProduct::class, 'add_brand_product']);
Route::get('/all-brand-product', [\App\Http\Controllers\BrandProduct::class, 'all_brand_product']);
Route::post('/save-brand-product', [\App\Http\Controllers\BrandProduct::class, 'save_brand_product']);
Route::get('/unactive-brand-product/{brand_product_id}', [\App\Http\Controllers\BrandProduct::class, 'unactive_brand_product']);
Route::get('/active-brand-product/{brand_product_id}', [\App\Http\Controllers\BrandProduct::class, 'active_brand_product']);

PHP, FILE_APPEND);
}

// [DB] tao bang
passthru('"' . PHP_BINARY . '" artisan migrate --force', $loi);
if ($loi) exit("Loi migrate (da Start MySQL chua?) - chup man hinh gui Claude\n");
// [/DB]

echo "XONG BAI 6! Nhan F5 trang admin, xem menu Thuong hieu san pham\n";
