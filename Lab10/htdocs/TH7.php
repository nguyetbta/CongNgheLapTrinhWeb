<?php
// Cach chay (trong thu muc shoplaravel):  php bai7.php
// Nho Start MySQL trong XAMPP truoc.

if (!is_file('artisan')) exit("Loi: hay chay trong thu muc shoplaravel\n");
if (!is_file('app/Http/Controllers/BrandProduct.php') || !is_file('app/Models/Brand.php')) {
    exit("Loi: chua lam bai 6\n");
}

// Controller: giu nguyen bai 6, them sua / cap nhat / xoa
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

    // Bai 7: sua thuong hieu
    public function edit_brand_product($brand_product_id)
    {
        $this->AuthLogin();
        $edit_brand_product = Brand::where('brand_id', $brand_product_id)->get();
        return view('admin.edit_brand_product')->with('edit_brand_product', $edit_brand_product);
    }

    public function update_brand_product(Request $request, $brand_product_id)
    {
        $this->AuthLogin();

        $brand = Brand::findOrFail($brand_product_id);
        $brand->brand_name = (string) $request->brand_product_name;
        $brand->brand_slug = $request->brand_product_slug ?: Str::slug($brand->brand_name);
        $brand->brand_desc = (string) $request->brand_product_desc;
        $brand->brand_status = (int) $request->brand_product_status;
        $brand->save();

        Session::put('message', 'Cập nhật thương hiệu sản phẩm thành công');
        return Redirect::to('/all-brand-product');
    }

    // Bai 7: xoa thuong hieu
    public function delete_brand_product($brand_product_id)
    {
        $this->AuthLogin();
        Brand::where('brand_id', $brand_product_id)->delete();
        Session::put('message', 'Xóa thương hiệu sản phẩm thành công');
        return Redirect::to('/all-brand-product');
    }
}

PHP);

// Trang sua thuong hieu
file_put_contents('resources/views/admin/edit_brand_product.blade.php', <<<'BLADE'
@extends('admin_layout')
@section('admin_content')
<div class="row">
    <div class="col-lg-12">
        <section class="panel">
            <header class="panel-heading">Cập nhật thương hiệu sản phẩm</header>
            <div class="panel-body">
                @if (Session::get('message'))
                    <span class="text-alert">{{ Session::pull('message') }}</span>
                @endif
                @foreach ($edit_brand_product as $key => $edit_value)
                <div class="position-center">
                    <form role="form" action="{{ url('/update-brand-product/'.$edit_value->brand_id) }}" method="post">
                        @csrf
                        <div class="form-group">
                            <label>Tên thương hiệu</label>
                            <input type="text" value="{{ $edit_value->brand_name }}" name="brand_product_name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Slug</label>
                            <input type="text" value="{{ $edit_value->brand_slug }}" name="brand_product_slug" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Mô tả thương hiệu</label>
                            <textarea style="resize: none" rows="6" class="form-control" name="brand_product_desc">{{ $edit_value->brand_desc }}</textarea>
                        </div>
                        <div class="form-group">
                            <label>Hiển thị</label>
                            <select name="brand_product_status" class="form-control input-sm m-bot15">
                                <option value="1" {{ $edit_value->brand_status == 1 ? 'selected' : '' }}>Hiển thị</option>
                                <option value="0" {{ $edit_value->brand_status == 0 ? 'selected' : '' }}>Ẩn</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-info">Cập nhật thương hiệu</button>
                    </form>
                </div>
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection

BLADE);

// Gan link sua / xoa vao trang liet ke
$listFile = 'resources/views/admin/all_brand_product.blade.php';
$list = file_get_contents($listFile);
if (strpos($list, '/edit-brand-product/') === false) {
    $old = <<<'BLADE'
<a href="#"><i class="fa fa-pencil-square-o text-success"></i></a>
                            <a href="#"><i class="fa fa-times text-danger"></i></a>
BLADE;
    $new = <<<'BLADE'
<a href="{{ url('/edit-brand-product/'.$brand_pro->brand_id) }}" title="Sửa"><i class="fa fa-pencil-square-o text-success" style="font-size:20px"></i></a>
                            <a onclick="return confirm('Bạn có chắc là muốn xóa thương hiệu này không?')" href="{{ url('/delete-brand-product/'.$brand_pro->brand_id) }}" title="Xóa"><i class="fa fa-times text-danger" style="font-size:20px"></i></a>
BLADE;
    $list = str_replace(["\r\n"], "\n", $list);
    $count = 0;
    $list = str_replace($old, $new, $list, $count);
    if (!$count) echo "CANH BAO: chua gan duoc nut sua/xoa - chup gui Claude\n";
    file_put_contents($listFile, $list);
}

// Route
if (strpos(file_get_contents('routes/web.php'), 'delete-brand-product') === false) {
    file_put_contents('routes/web.php', <<<'PHP'

// Brand Product - sua, xoa (bai 7)
Route::get('/edit-brand-product/{brand_product_id}', [\App\Http\Controllers\BrandProduct::class, 'edit_brand_product']);
Route::post('/update-brand-product/{brand_product_id}', [\App\Http\Controllers\BrandProduct::class, 'update_brand_product']);
Route::get('/delete-brand-product/{brand_product_id}', [\App\Http\Controllers\BrandProduct::class, 'delete_brand_product']);

PHP, FILE_APPEND);
}

echo "XONG BAI 7! Nhan F5 trang Liet ke thuong hieu san pham\n";
