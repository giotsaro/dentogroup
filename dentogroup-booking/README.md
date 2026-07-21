# DentoGroup Booking Manager — WordPress Plugin

**Version:** 1.0.0  
**Requires WordPress:** 6.0+  
**Requires PHP:** 8.0+  

---

## ფაილების სტრუქტურა

```
dentogroup-booking/
├── dentogroup-booking.php          # მთავარი plugin ფაილი
├── includes/
│   ├── class-db.php                # მონაცემთა ბაზა (CRUD)
│   ├── class-api.php               # REST API endpoints
│   ├── class-notify.php            # WhatsApp & Telegram
│   ├── class-admin.php             # Admin panel + Settings
│   └── class-frontend.php          # Shortcodes
├── assets/
│   ├── css/
│   │   ├── admin.css               # Admin dashboard სტილი
│   │   └── frontend.css            # Public form სტილი
│   └── js/
│       ├── admin.js                # Dashboard (კალენდარი, CRUD)
│       └── frontend.js             # Public form AJAX
```

---

## დაყენება

1. `dentogroup-booking` საქაღალდე ZIP-ად შეფუთეთ
2. WordPress Admin → **Plugins → Add New → Upload Plugin**
3. Activate
4. მენიუში გამოჩნდება **DC Booking**

---

## REST API Endpoints

| Method | Endpoint | აღწერა |
|--------|----------|--------|
| `GET` | `/wp-json/dcb/v1/bookings` | ყველა ჯავშანი |
| `POST` | `/wp-json/dcb/v1/bookings` | ახალი ჯავშანი (admin) |
| `PUT` | `/wp-json/dcb/v1/bookings/{id}` | განახლება |
| `DELETE` | `/wp-json/dcb/v1/bookings/{id}` | წაშლა |
| `POST` | `/wp-json/dcb/v1/notify` | WA/TG შეტყობინება |
| `GET` | `/wp-json/dcb/v1/stats` | სტატისტიკა |
| `POST` | `/wp-json/dcb/v1/public/book` | Public ფორმა (no auth) |

---

## Shortcodes

```
[dc_booking_form]
[dc_booking_form title="ვიზიტის ჩაწერა"]
[dc_booking_calendar]
```

---

## WhatsApp ინტეგრაცია

**API-ს გარეშე (Click-to-chat):**
- ადმინ პანელში ჯავშანზე დააჭირეთ 📨
- "WhatsApp-ით გაგზავნა" გახსნის WhatsApp-ს პაციენტის ნომრით და მზა შეტყობინებით
- **API key არ სჭირდება**

**Twilio/Meta API (სურვილისამებრ):**
- Settings → Twilio SID, Token, From Number

---

## Telegram ინტეგრაცია

1. Telegram → **@BotFather** → `/newbot`
2. მიიღეთ **Bot Token**
3. **@userinfobot** → `/start` → Chat ID
4. Plugin Settings → Telegram Bot Token + Chat ID
5. **კავშირის ტესტი** → "✅ @yourbot"

**ავტომატური შეტყობინება:**
- ახალი public ჯავშანი → Admin-ს Telegram-ში მოდის შეტყობინება
- ადმინი პანელიდან → ნებისმიერ ჯავშანზე Telegram/WhatsApp

---

## შეტყობინების შაბლონი

```
🦷 *DentoGroup — ვიზიტი დადასტურებულია!*

👤 პაციენტი: [სახელი]
📞 ტელეფონი: [ტელეფონი]
📅 თარიღი: [თარიღი]
⏰ დრო: [დრო]
🏥 სერვისი: [სერვისი]
👨‍⚕️ ექიმი: [ექიმი]

გმადლობთ ნდობისთვის! 😊
```

---

## მხარდაჭერა

📧 info@dentogroup.ge  
🌐 dentogroup.ge
