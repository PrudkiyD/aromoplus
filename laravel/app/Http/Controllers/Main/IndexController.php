<?php

namespace App\Http\Controllers\Main;
use App\Http\Controllers\Controller;
use App\Models\Catalog\Category;
use App\Models\Page\Page;
use App\Models\Page\Element;
use App\Models\Page\Slider;
use App\Models\Catalog\Product;
use App\Models\Catalog\PriceList;
use App\Models\Catalog\Price;
use App\Models\Catalog\ProductImages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use App\Models\Order\Order;
use App\Models\User\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class IndexController extends Controller
{
    public function test(Request $request){
        return response()->json([
                'status' => 'ok',
            ]);
    }
    public function index(Request $request)
    {
        $page = Page::where('slug', 'home')->get();
        $title = $page->first()->title;
        $title_page = $page->first()->name;
        $pages = Page::where('is_published', true)->get();

        $slider = Slider::all();
        $about_us = Element::where('slug', 'pro-nas')->first();


        $price_list_id = $request->cookie('user_price', 1);

        $category = Category::where('slug', 'sale')->firstOrFail();
        $sale_products = $category->products()
            ->where('is_published', true)
            ->orderBy('availability', 'asc')
            ->with(['discounts' => function ($q) use ($price_list_id) {
                $q->where('price_list_id', $price_list_id);
            }])
            ->paginate(4);
        
        $category = Category::where('slug', 'rekomendovani')->firstOrFail();
        $recomend_products = $category->products()
            ->where('is_published', true)
            ->orderBy('availability', 'asc')
            ->with(['discounts' => function ($q) use ($price_list_id) {
                $q->where('price_list_id', $price_list_id);
            }])
            ->paginate(4);

        $category = Category::where('slug', 'populyarni')->firstOrFail();
        $populyarni_products = $category->products()
            ->where('is_published', true)
            ->orderBy('availability', 'asc')
            ->with(['discounts' => function ($q) use ($price_list_id) {
                $q->where('price_list_id', $price_list_id);
            }])
            ->paginate(4);

        return view('home', compact('title', 
                                    'title_page',  
                                    'slider', 
                                    'about_us',
                                    'sale_products',
                                    'recomend_products',
                                    'populyarni_products'
                                ));
    }

    public function orenda(){
        return redirect('/services/orenda');
    }

    public function remont(){
        return redirect('/services/remont');
    }
    
    public function sitemap()
    {
        $urls = [
            URL::to('/'),
            URL::to('/catalog/detali'),
            URL::to('/catalog/forcoffee'),
            URL::to('/services/orenda'),
            URL::to('/services/remont'),
        ];

        
        
        $products = Product::where('is_published', true)->get();
        foreach ($products as $product) {
            $urls[] = URL::to('/catalog/product/' . $product->id);
        }
        
        

        $content = view('sitemap', compact('urls'));

        return response($content, 200)
            ->header('Content-Type', 'application/xml');
    }


    public function attach(): JsonResponse
    {
        set_time_limit(0);

        $created = 0;
        $attached = 0;
        $skipped = [];

        Order::where(function ($query) {
            $query->whereNull('customer_id')->orWhere('customer_id', 0);
        })->chunkById(200, function ($orders) use (&$created, &$attached, &$skipped) {
            foreach ($orders as $order) {
                $phoneKey = $this->phoneKey($order->phone_number);

                // Немає коректного телефону: пропускаємо
                if ($phoneKey === null) {
                    $skipped[] = $order->id;
                    continue;
                }

                DB::transaction(function () use ($order, $phoneKey, &$created, &$attached) {
                    $customer = $this->findCustomer($phoneKey);

                    if ($customer) {
                        $attached++;
                    } else {
                        $customer = Customer::create([
                            'name' => $this->customerName($order),
                            'phone' => trim($order->phone_number),
                        ]);
                        $created++;
                    }

                    $order->customer_id = $customer->id;
                    $order->timestamps = false; // не змінюємо updated_at у старих замовленнях
                    $order->saveQuietly();
                });
            }
        });

        return response()->json([
            'created' => $created,
            'attached' => $attached,
            'skipped_order_ids' => $skipped,
        ]);
    }

    /**
     * Останні 9 цифр номера: +380 67 123-45-67, 380671234567 і 0671234567 дають 671234567.
     */
    private function phoneKey(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        return strlen($digits) >= 9 ? substr($digits, -9) : null;
    }

    private function findCustomer(string $phoneKey): ?Customer
    {
        // Прибираємо пробіли, дужки, дефіси та крапки з номера в базі перед порівнянням
        $column = 'phone';
        foreach ([' ', '-', '(', ')', '.'] as $char) {
            $column = "REPLACE({$column}, '{$char}', '')";
        }

        return Customer::whereRaw("RIGHT({$column}, 9) = ?", [$phoneKey])
            ->orderBy('id')
            ->first();
    }

    /**
     * "Прізвище По батькові Ім'я / Організація". Порожні частини пропускаються.
     */
    private function customerName(Order $order): string
    {
        $fullName = $this->joinFilled(' ', [
            $order->last_name,
            $order->middle_name,
            $order->first_name,
        ]);

        $name = $this->joinFilled(' / ', [$fullName, $order->organization]);

        // Якщо немає ні ПІБ, ні організації, підставляємо телефон
        return $name !== '' ? $name : trim($order->phone_number);
    }

    private function joinFilled(string $separator, array $parts): string
    {
        $parts = array_map(fn ($part) => trim((string) $part), $parts);

        return implode($separator, array_filter($parts, fn ($part) => $part !== ''));
    }

    private function result(string $status, string $message, Order $order, int $code = 200): JsonResponse
    {
        return response()->json([
            'status' => $status,
            'message' => $message,
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
        ], $code);
    }

}
