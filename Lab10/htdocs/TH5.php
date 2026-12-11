<?php
// Cach chay (trong thu muc shoplaravel):  php bai5.php

$sidebarFile = 'resources/views/elements/sidebar.blade.php';
$listFile    = 'resources/views/admin/all_category_product.blade.php';
$ctrlFile    = 'app/Http/Controllers/CategoryProduct.php';
if (!is_file('artisan')) exit("Loi: hay chay trong thu muc shoplaravel\n");
foreach ([$sidebarFile, $listFile, $ctrlFile] as $f) {
    if (!is_file($f)) exit("Loi: thieu $f (chua lam bai 1 hoac bai 4)\n");
}

// Noi dung 1: HomeController
file_put_contents('app/Http/Controllers/HomeController.php', <<<'PHP'
<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index()
    {
        $cate_product = DB::table('tbl_category_product')
            ->where('category_status', '1')
            ->orderBy('category_id', 'desc')
            ->get();

        return view('pages.home')->with('category', $cate_product);
    }
}

PHP);

$web = str_replace("\r\n", "\n", file_get_contents('routes/web.php'));
$web = preg_replace('#Route::get\(\'/\', function \(\) \{.*?\n\}\);#s',
    "Route::get('/', [\\App\\Http\\Controllers\\HomeController::class, 'index']);", $web);
if (strpos($web, 'unactive-category-product') === false) {
    $web .= <<<'PHP'

Route::get('/unactive-category-product/{category_product_id}', [\App\Http\Controllers\CategoryProduct::class, 'unactive_category_product']);
Route::get('/active-category-product/{category_product_id}', [\App\Http\Controllers\CategoryProduct::class, 'active_category_product']);

PHP;
}
file_put_contents('routes/web.php', $web);

// Sidebar: thay danh muc mau bang du lieu tu CSDL
$sidebar = file_get_contents($sidebarFile);
$moi = <<<'BLADE'
<div class="panel-group category-products" id="accordian"><!--category-productsr-->
    @php
        // Cac trang khong di qua HomeController van co danh muc
        $category = $category ?? \Illuminate\Support\Facades\DB::table('tbl_category_product')
            ->where('category_status', '1')->orderBy('category_id', 'desc')->get();
    @endphp
    @foreach ($category as $key => $cate)
        <div class="panel panel-default">
            <div class="panel-heading">
                <h4 class="panel-title"><a href="{{ url('/danh-muc-san-pham/'.$cate->slug_category_product) }}">{{ $cate->category_name }}</a></h4>
            </div>
        </div>
    @endforeach
</div><!--/category-products-->
BLADE;
$sidebar = preg_replace_callback('#<div class="panel-group category-products"[^>]*>.*?<!--/category-products-->#s',
    fn () => $moi, $sidebar, 1, $n);
if (!$n) echo "CANH BAO: khong tim thay khoi danh muc trong sidebar - chup gui Claude\n";
file_put_contents($sidebarFile, $sidebar);

// Noi dung 2: an / hien
$ctrl = rtrim(file_get_contents($ctrlFile));
if (strpos($ctrl, 'unactive_category_product') === false) {
    $ham = <<<'PHP'

    // An hien danh muc: 1 la hien, 0 la an
    public function unactive_category_product($category_product_id)
    {
        $this->AuthLogin();
        DB::table('tbl_category_product')->where('category_id', $category_product_id)->update(['category_status' => 0]);
        Session::put('message', 'Ẩn danh mục sản phẩm thành công');
        return Redirect::to('/all-category-product');
    }

    public function active_category_product($category_product_id)
    {
        $this->AuthLogin();
        DB::table('tbl_category_product')->where('category_id', $category_product_id)->update(['category_status' => 1]);
        Session::put('message', 'Kích hoạt danh mục sản phẩm thành công');
        return Redirect::to('/all-category-product');
    }
}

PHP;
    file_put_contents($ctrlFile, substr($ctrl, 0, strrpos($ctrl, '}')) . ltrim($ham, "\r\n"));
}

$list = file_get_contents($listFile);
foreach (['up' => 'unactive', 'down' => 'active'] as $icon => $hanhdong) {
    $list = str_replace(
        "<a href=\"#\"><span class=\"fa-thumb-styling fa fa-thumbs-$icon\">",
        "<a href=\"{{ url('/$hanhdong-category-product/'.\$cate_pro->category_id) }}\"><span class=\"fa-thumb-styling fa fa-thumbs-$icon\" style=\"font-size:24px\">",
        $list
    );
}
file_put_contents($listFile, $list);

echo "XONG BAI 5!\n";
