<?php
// Cach chay (trong thu muc shoplaravel):  php bai8.php
// Nho Start MySQL trong XAMPP truoc.

if (!is_file('artisan')) exit("Loi: hay chay trong thu muc shoplaravel\n");
$sidebarFile = 'resources/views/elements/sidebar.blade.php';
if (!is_file($sidebarFile)) exit("Loi: chua lam bai 1\n");
if (!is_file('app/Models/Brand.php')) exit("Loi: chua lam bai 6\n");

// Buoc 1: thay khung Brands mau trong sidebar bang thuong hieu lay tu database
$brandBlock = <<<'BLADE'
<div class="brands_products"><!--brands_products-->
    <h2>Thương hiệu sản phẩm</h2>
    <div class="brands-name">
        <ul class="nav nav-pills nav-stacked">
            @php
                $brand = $brand ?? \App\Models\Brand::where('brand_status', 1)->orderBy('brand_id', 'desc')->get();
            @endphp
            @foreach ($brand as $key => $brand_item)
                <li><a href="{{ url('/thuong-hieu-san-pham/'.$brand_item->brand_slug) }}">{{ $brand_item->brand_name }}</a></li>
            @endforeach
        </ul>
    </div>
</div><!--/brands_products-->
BLADE;

$sidebar = file_get_contents($sidebarFile);
if (strpos($sidebar, '/thuong-hieu-san-pham/') === false) {
    $sidebar = preg_replace(
        '#<div class="brands_products">.*?</div>\s*<!--/brands_products-->#s',
        str_replace('$', '\$', $brandBlock),
        $sidebar, 1, $n
    );
    if (!$n) exit("Loi: khong tim thay khung Brands trong sidebar - chup gui Claude\n");
    file_put_contents($sidebarFile, $sidebar);
}

// Buoc 2: HomeController truyen them bien brand cho trang chu (nhu de bai)
$homeFile = 'app/Http/Controllers/HomeController.php';
if (is_file($homeFile)) {
    $home = file_get_contents($homeFile);
    if (strpos($home, "'brand'") === false) {
        $home = preg_replace(
            "#(return\s+view\('pages\.home'\)[^;]*);#",
            "$1->with('brand', \\App\\Models\\Brand::where('brand_status', 1)->orderBy('brand_id', 'desc')->get());",
            $home, 1, $n
        );
        if ($n) file_put_contents($homeFile, $home);
        else echo "Ghi chu: khong sua duoc HomeController, sidebar van tu lay du lieu nen van chay\n";
    }
}

passthru('"' . PHP_BINARY . '" artisan view:clear');
echo "XONG BAI 8! Mo trang chu 127.0.0.1:8000, xem khung Thuong hieu san pham\n";
