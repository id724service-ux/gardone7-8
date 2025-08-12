# Used Laptop Pricer

- نویسنده: hoseinmos
- Text Domain: `used-laptop-pricer` — Locale: `fa_IR`
- واحد پول: تومان — قابل تنظیم در ادمین
- داده پیش‌فرض: ندارد (بعد از نصب همه لیست‌ها خالی)

## ویژگی‌ها
- فرم کاربر با ۴ فیلد: CPU، RAM، GPU، Storage
- محاسبه قیمت با ضرایب وزنی، Range حداقل/حداکثر، سقف/کف، سیاست Both
- ایمپورت/اکسپورت XLSX/CSV (PhpSpreadsheet) + پیش‌نمایش Diff + آرشیو موارد غایب
- مدیریت گروه‌ها (`ulp_group`) و حذف ایمن + Bulk Edit (درصدی/قیمت ثابت/گردکردن)
- REST API: `/wp-json/used-laptop-pricer/v1/token`، `/calc`، `/search`
- دکمه «خواندن خودکار مشخصات» فقط روی دسکتاپ؛ در نبود اپ ⇒ مودال راهنما
- اپ دسکتاپ Go (پوشه `desktop-app`) — سرور لوکال `127.0.0.1:<port>` و Endpoint `/specs?token=...`
- امنیت: Nonce، sanitize/validate، محدودیت فایل
- تست‌ها: PHPUnit (Calculator و ...)، Playwright (فرانت)

## نصب
1. پوشه `used-laptop-pricer` را در افزونه‌های وردپرس قرار دهید و فعال کنید.
2. با Composer پکیج‌ها را نصب کنید:
```bash
composer install
```
3. در ادمین، تنظیمات افزونه را شخصی‌سازی کنید. هیچ داده‌ای از پیش وجود ندارد؛ از Import یا افزودن دستی استفاده کنید.
4. برای نمایش فرم، شورت‌کد زیر را در برگه قرار دهید:
```
[used_laptop_pricer_form]
```

## قالب Template.xlsx
- Sheet ها: `CPU(name, base_price, group)`، `GPU(name, base_price, group)`، `RAM(size_gb, base_price, group)`، `STORAGE(type[SSD|HDD], size_gb, base_price, group)`
- کلیدهای به‌روزرسانی: CPU/GPU بر اساس `name`، RAM بر اساس `size_gb`، Storage بر اساس `type + size_gb`

## اپ دسکتاپ (Go)
- Endpoint: `/specs?token=...`
- JSON نمونه:
```json
{
  "cpu": {"name": "..."},
  "ram": {"total_gb": 16},
  "gpu": {"name": "..."},
  "storage": [
    {"type": "SSD", "size_gb": 512},
    {"type": "HDD", "size_gb": 1024}
  ]
}
```

## امنیت
- Import اتمیک (در حالت پیش
نمایش اعمال نمی‌شود)
- اندازه و نوع فایل محدود

## مجوز
GPL-2.0-or-later