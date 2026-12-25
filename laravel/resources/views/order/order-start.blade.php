@extends('base.base')

@section('content')
<link rel="stylesheet" href="/storage/css/startorder.css">

<section>
    <h1>{{ $title }}</h1>
</section>
<hr>
<section style="display: flex; flex-wrap: wrap; gap: 10px;margin-bottom: 20px;">
    <div role="status" style="flex: 1 1 100%; box-sizing: border-box; padding: 5px 5px; background: #fff8e6; border: 1px solid #f0c36d; border-left: 5px solid #e69a00; border-radius: 8px; color: #4a3500; font-size: 16px; line-height: 1.5;">
        <strong style="display: block; margin-bottom: 4px;">Графік відправлень на свята</strong>
        З 30 грудня по 4 січня включно замовлення не відправляються.
        Оформити замовлення на сайті можна в будь-який час, відправлення відновимо 5 січня.
        <span style="display: block; margin-top: 4px;">Дякуємо за розуміння та бажаємо вам гарних і затишних свят! 🎄</span>
    </div>
</section>
<section style="display: flex; flex-wrap: wrap; gap: 10px;">
    <form class="chekoutform" method="post" action="/order/save">
        <h3>Контактна інформація</h3>
        @csrf
        <input class="input-main" type="text" name="last_name" id="last_name" placeholder="Прізвище" required value="">
        <input class="input-main" type="text" name="first_name" id="first_name" placeholder="Ім'я" required value="">
        <input class="input-main" type="text" name="middle_name" id="middle_name" placeholder="По батькові" required value="">
        <input class="input-main" type="text" name="organization" id="organization" placeholder="Організація" value="">
        <input class="input-main phone" type="text" name="phone_number" id="phone_number" placeholder="Номер телефону" required value="">

        <hr>
        <h3>Доставка</h3>
        <select class="select-main delivery" name="delivery" id="delivery">
            <option value="nova">Нова пошта</option>
            <option value="cat">Адресна доставка до дверей по Україні</option>
        </select>

        <input class="input-main city" type="text" name="city" id="street" placeholder="Місто" value="">

        <input class="input-main department" type="text" name="department" id="department" placeholder="Відділення" value="">
        
        <input class="input-main street" type="text" name="street" id="street" placeholder="Вулиця" value="">

        <input class="input-main addresses" type="text" name="addresses" id="addresses" placeholder="Номер будинку" value="">

        <select class="select-main" name="payment_type" id="payment_type">
            <option value="nal">Оплата при отриманні</option>
            <option value="fop">Реквізити ФОП</option>
            <option value="tov">Рахунок ТОВ</option>
        </select>

        <hr>
        <h3>Коментар</h3>
        <textarea class="input-main" name="comment" id="comment" cols="30" rows="5" placeholder="Коментар..."></textarea>

        <button type="submit" class="button-main chekout">Оформити замовлення</button>
    </form>

    <div class="basketBlock">
        <div class="basketTitle">
            <h3>Товари в замовленні</h3>
            <p id="closeBasket"></p>
        </div>
        <ul class="basket-list"></ul>
        <div class="totalBloc">
            <div style="font-weight: 600; font-size: 16px;">Загальна сума:</div>
            <div style="font-weight: 600; font-size: 16px;" class="totalBasket"></div>
        </div>
    </div>
</section>

<script src="/storage/js/startorder.js"></script>
@endsection
