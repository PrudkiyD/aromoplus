<?php

namespace App\Http\Controllers\Order;
use App\Models\User\User;
use App\Models\User\Customer;
use App\Http\Controllers\Controller;
use App\Models\Catalog\Category;
use App\Models\Page\Page;
use App\Models\Page\Element;
use App\Models\Page\Slider;
use App\Models\Catalog\Product;
use App\Models\Order\Basket;
use App\Models\Order\Order;
use App\Models\Order\City;
use App\Models\Order\ProductItem;
use App\Models\Order\Warehouse;
use App\Models\Catalog\PriceList;
use App\Models\Catalog\Price;
use App\Models\Catalog\ProductImages;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;


class OrderController extends Controller
{

    function generateUniqueOrderNumber(): string
    {
        do {
            $number = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT); // 6-значний номер
        } while (Order::where('number', $number)->exists());

        return $number;
    }

    public function checkOrCreateBasketKey()
    {
        $cookieKey = 'user_key';
        $userKey = request()->cookie($cookieKey) ?? null;

        if ($userKey) {
            $basketKey = $userKey;
        } else {
            $cookieKey = 'basket_key';
            $basketKey = request()->cookie($cookieKey);

            if (!$basketKey) {
                $basketKey = Str::uuid()->toString();
                Cookie::queue(Cookie::make($cookieKey, $basketKey, 60 * 24 * 180));
            }
        }

        return $basketKey;
    }


    public function start()
    {
        $page = Page::where('slug', 'home')->get();
        $title = "Оформити замовлення";
        $title_page = "Оформити замовлення";
        $cardHiden = TRUE;

        return view('order.order-start', compact('title', 
                                    'title_page',
                                    'cardHiden',
                                    ));
    }

    public function save(Request $request)
    {
        $cookieKey = 'user_key';
        $userKey = request()->cookie($cookieKey) ?? null;

        $price_list_id = $request->cookie('user_price', 1);

        if(!$price_list_id){
            $price_list_id = 1;
        }

        $session_key = $this->checkOrCreateBasketKey();
        $basket = Basket::where('session_key', $session_key)->first();
        $order_number = $this->generateUniqueOrderNumber();

        // Вибираємо дані з POST
        $data = $request->only([
            'first_name',
            'last_name',
            'middle_name',
            'organization',
            'phone_number',
            'delivery',
            'city',
            'department',
            'street',
            'addresses',
            'payment_type',
            'comment',
        ]);
        
        $order_key = Str::uuid()->toString();


        if (!User::where('id', $userKey)->exists()) {
            $userKey = null;
        }   

        // Створюємо замовлення
        $order = Order::create([
            'user_id'       => $userKey,
            'number'        => $order_number,
            'status'        => 'new',
            'first_name'    => $data['first_name'] ?? null,
            'last_name'     => $data['last_name'] ?? null,
            'middle_name'   => $data['middle_name'] ?? null,
            'organization'  => $data['organization'] ?? null,
            'phone_number'  => $data['phone_number'] ?? null,
            'delivery'      => $data['delivery'] ?? null,
            'city'          => $data['city'] ?? null,
            'department'    => $data['department'] ?? null,
            'street'        => $data['street'] ?? null,
            'addresses'     => $data['addresses'] ?? null,
            'payment_type'  => $data['payment_type'] ?? null,
            'comment'       => $data['comment'] ?? null,
            'key'           => $order_key,
            'price_list_id' => $price_list_id,
            'total'         => $basket->total ?? 0,
            'ttn'           => 'Не створено',
            'send'          => 0
        ]);

        // Переносимо товари з корзини в замовлення
        ProductItem::where('basket_id', $basket->id)
            ->update(['order_id' => $order->id,
                        'basket_id' => null,
                    ]);

        // Видаляємо корзину
        $basket->delete();

        // Прив'язуємо клієнта. Помилка тут не повинна зірвати оформлення замовлення
        try {
            $this->attachCustomer($order);
        } catch (\Throwable $e) {
            report($e);
        }

        session(['order_successful' => true]);

        $text = "🛒 <b>Нове замовлення #{$order->id}</b>\n";
        $text .= "👤 {$order->first_name} {$order->last_name}\n";
        $text .= "💰 Сума: {$order->total} грн\n";
        $text .= "https://aromoplus.com.ua/order/tracker/{$order->key}";

        Http::post("https://api.telegram.org/bot" . env('TG_TOKEN') . "/sendMessage", [
            'chat_id' => env('TG_ID_ADMIN'),
            'text' => $text,
            'parse_mode' => 'HTML'
        ]);

        return redirect('order/successful/' .$order->key);
    }


    public function successful($key){
        $orderSuccess = session('order_successful'); 

        if($orderSuccess){
            session(['order_successful' => false]);

            $title = "Замовлення успішно оформлене";
            $title_page = "Замовлення успішно оформлене";
            $order = Order::with('productItems')->where('key', $key)->first();

            return view('order.successful', compact('title', 
                                    'title_page',
                                    'order'
                                ));
            
        }else{
            return redirect('order/tracker/' .$key);
        }
    }

    /**
     * Шукає клієнта за телефоном, а якщо не знайшов, створює нового і прив'язує до замовлення.
     */
    private function attachCustomer(Order $order): void
    {
        if (! empty($order->customer_id)) {
            return;
        }

        $phoneKey = $this->phoneKey($order->phone_number);

        if ($phoneKey === null) {
            return;
        }

        $customer = $this->findCustomer($phoneKey) ?? Customer::create([
            'name' => $this->customerName($order),
            'phone' => trim($order->phone_number),
        ]);

        $order->customer_id = $customer->id;
        $order->saveQuietly();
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

        return $name !== '' ? $name : trim($order->phone_number);
    }

    private function joinFilled(string $separator, array $parts): string
    {
        $parts = array_map(fn ($part) => trim((string) $part), $parts);

        return implode($separator, array_filter($parts, fn ($part) => $part !== ''));
    }
}