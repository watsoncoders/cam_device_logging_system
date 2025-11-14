# cam_device_logging_system
# Visitor Snapshot & Tracking System (PHP 8.3)

מערכת PHP קלה לשילוב בכל אתר, המאפשרת:

- 📸 צילום תמונה (snapshot) מהמצלמה של המשתמש (בהסכמה בלבד)
- 📍 קבלת מיקום (GPS) ושמירתו
- 🌍 שמירת IP + מדינה (דרך פונקציית geocoding)
- 🧑‍💻 אזור אדמין לצפייה בזמן אמת בכל המשתמשים והצילומים
- ⏱ Rate limit – צילום אחד לכל משתמש כל 30 דקות
- 🖼 גלריית תמונות לכל משתמש באדמין

נבנה עבור PHP **8.3** + MySQL / MariaDB, ומיועד להטמעה מהירה בכל אתר קיים.

---

## 📁 מבנה כללי של הפרויקט

מומלץ מבנה (ניתן לשנות לפי הצורך):

```text
project-root/
├─ public/
│  ├─ capture.js
│  ├─ user_heartbeat.php
│  ├─ save_snapshot.php
│  ├─ snapshot_bootstrap.php
│  └─ uploads/              # התמונות וה־JSON נשמרים כאן
│
├─ admin/
│  ├─ login.php
│  ├─ dashboard.php
│  ├─ create_admin.php
│  ├─ api_users.php
│  ├─ api_user_details.php
│  ├─ api_user_gallery.php
│  ├─ api_request_snapshot.php
│  └─ api_logs.php
│
└─ README.md
