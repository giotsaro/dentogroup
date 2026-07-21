# DentoGroup WordPress Theme

**Version:** 1.0.0  
**Requires WordPress:** 6.0+  
**Requires PHP:** 8.0+  
**License:** GPLv2 or later

---

## სტომატოლოგიური კლინიკის WordPress თემა | Dental Clinic WordPress Theme

სამი ენის მხარდაჭერით: **ქართული · English · Русский**

---

## ფაილების სტრუქტურა / File Structure

```
dentogroup-theme/
├── style.css                    # Theme metadata + base CSS
├── functions.php                # Theme setup, CPTs, AJAX, Customizer
├── index.php                    # Fallback archive template
├── front-page.php               # Homepage template
├── header.php                   # Site header
├── footer.php                   # Site footer
├── page.php                     # Generic page template
├── single.php                   # Single post template
│
├── template-parts/
│   ├── services-grid.php        # Services grid component
│   ├── doctors-grid.php         # Doctors grid component
│   ├── testimonials-grid.php    # Testimonials grid component
│   └── booking-form.php         # AJAX booking form
│
├── assets/
│   ├── css/
│   │   ├── header.css           # Header & navigation styles
│   │   ├── hero.css             # Hero, sections, footer styles
│   │   └── components.css       # Shared UI components
│   ├── js/
│   │   ├── main.js              # Main JS (menu, booking AJAX, animations)
│   │   └── language-switcher.js # Language switching logic
│   └── images/                  # Theme images (add your own)
│
└── languages/
    ├── dentacare-ka_GE.po       # Georgian translations
    ├── dentacare-en_US.po       # English translations
    └── dentacare-ru_RU.po       # Russian translations
```

---

## დაყენება / Installation

1. **ZIP ფაილის მომზადება**: `dentogroup-theme` საქაღალდე შეიფუთეთ ZIP-ად
2. **WordPress Admin**: `Appearance → Themes → Add New → Upload Theme`
3. **აქტივაცია**: თემის ჩართვა
4. **Front Page**: `Settings → Reading → A static page` → ახალი გვერდი + Front Page template

---

## ენის შეცვლა / Language Switching

ენა შეიცვლება სამი გზით:
- URL parameter: `?lang=ka`, `?lang=en`, `?lang=ru`
- Header-ის ღილაკებით: **ქარ / ENG / РУС**
- Cookie-ში ინახება 30 დღე

---

## Custom Post Types

| CPT | Slug | აღწერა |
|-----|------|--------|
| `dc_service` | `/services` | სტომატოლოგიური სერვისები |
| `dc_doctor` | `/doctors` | ექიმების პროფილები |
| `dc_testimonial` | — | პაციენტთა შეფასებები |

---

## Customizer Options

`Appearance → Customize → კლინიკის ინფორმაცია`:
- **ტელეფონი** — საკონტაქტო ნომერი
- **ელ-ფოსტა** — ელ. მისამართი  
- **მისამართი** — კლინიკის მდებარეობა
- **Primary Color** — მთავარი ფერი (#1a6fa8)
- **Accent Color** — დამატებითი ფერი (#2aab7e)

---

## AJAX Booking Form

ფორმა იგზავნება `wp_ajax_dentacare_booking` action-ით.  
ჯავშანი ინახება `dc_booking` CPT-ში და ეგზავნება admin-ს ელ-ფოსტაზე.

---

## Recommended Plugins

- **WPML** ან **Polylang** — გაფართოებული მრავალენიანობისთვის
- **Yoast SEO** — SEO ოპტიმიზაცია
- **Contact Form 7** — დამატებითი ფორმები
- **WooCommerce** — ონლაინ გადახდები

---

## მხარდაჭერა / Support

📧 info@dentogroup.ge  
🌐 dentogroup.ge
