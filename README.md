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
Visitor Snapshot & Tracking System (PHP 8.3)

מערכת PHP קלה לשילוב בכל אתר, המאפשרת:

- צילום תמונה (snapshot) מהמצלמה של המשתמש (בהסכמה בלבד)
- קבלת מיקום (GPS) ושמירתו
- שמירת IP + מדינה (דרך פונקציית geocoding)
- אזור אדמין לצפייה בזמן אמת בכל המשתמשים והצילומים
- Rate limit – צילום אחד לכל משתמש כל 30 דקות
- גלריית תמונות לכל משתמש באדמין

נבנה עבור PHP 8.3 + MySQL / MariaDB, ומיועד להטמעה מהירה בכל אתר קיים.

------------------------------------------------------------

 מבנה הפרויקט
----------------

project-root/
├─ public/
│  ├─ capture.js
│  ├─ user_heartbeat.php
│  ├─ save_snapshot.php
│  ├─ snapshot_bootstrap.php
│  └─ uploads/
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
└─ README.txt

------------------------------------------------------------

 בסיס נתונים (MySQL)
----------------------

טבלאות: admin_users, snapshot_events, tracked_users, snapshot_requests
(ראה README.md המקורי לכל סכמת הטבלאות המלאה)

------------------------------------------------------------

 איך לשלב באתר
----------------

בכל עמוד PHP שבו אתה רוצה שהמערכת תפעל:

require_once '/path/to/public/snapshot_bootstrap.php';

זה ייצור / יזהה user_numeric_id, יציג UI הסכמה, ויטען capture.js.

------------------------------------------------------------

 אזור אדמין
-------------

התחברות:
https://your-domain.com/admin/login.php

מאפשר:
- צפייה בכל המשתמשים המחוברים
- מידע חי ופעולות בזמן אמת
- בקשה לצילום מרחוק
- גלריית תמונות של כל משתמש
- לוגים חיים של כל הצילומים

------------------------------------------------------------

 אזהרות אבטחה
---------------

- חובה HTTPS
- חובה לקבל הסכמה מהמשתמש
- מומלץ למחוק create_admin.php לאחר יצירת המשתמש הראשון
- רצוי להגביל גישה לאדמין לפי כתובות IP

------------------------------------------------------------

 הערות נוספות
----------------

המערכת גמישה. תוכל להרחיב אותה:
- geocoding אמיתי
- מפה חיה (Leaflet)
- WebSocket ללוגים חיים
- הפיכה לפלאגין וורדפרס

