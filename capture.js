// author: pablo rotem

// author: pablo rotem

const consentCheckbox = document.getElementById('consentCheckbox');
const startBtn        = document.getElementById('startBtn');
const captureBtn      = document.getElementById('captureBtn');
const statusBox       = document.getElementById('statusBox');
const captureStatus   = document.getElementById('captureStatus');
const video           = document.getElementById('preview');
const canvas          = document.getElementById('snapshot');

let mediaStream   = null;
let lastPosition  = null; // { lat, lng, accuracy }
let deviceType    = null; // mobile / tablet / desktop

// זיהוי סוג המכשיר בצד לקוח
function detectDeviceType() {
    const ua = navigator.userAgent.toLowerCase();

    if (ua.includes('ipad') || ua.includes('tablet')) {
        return 'tablet';
    }

    if (ua.includes('mobile') || ua.includes('iphone') || ua.includes('android')) {
        return 'mobile';
    }

    // fallback – אפשר גם לבדוק גודל מסך אם תרצה
    return 'desktop';
}

// בזמן טעינת הדף – לזהות ולהחזיק במשתנה גלובלי
deviceType = detectDeviceType();

// הפעלת הכפתור רק לאחר אישור המשתמש
consentCheckbox.addEventListener('change', () => {
    startBtn.disabled = !consentCheckbox.checked;
    if (!consentCheckbox.checked) {
        statusBox.textContent = 'יש לסמן הסכמה לפני התחלת תהליך.';
        statusBox.className = 'status';
    } else {
        statusBox.textContent = 'אפשר להתחיל – לחץ/י על "הפעל מצלמה ובקש מיקום".';
        statusBox.className = 'status ok';
    }
});

startBtn.addEventListener('click', async () => {
    if (!consentCheckbox.checked) {
        statusBox.textContent = 'אי אפשר להמשיך ללא הסכמה מפורשת.';
        statusBox.className = 'status err';
        return;
    }

    statusBox.textContent = 'מבקש הרשאות מצלמה ומיקום...';
    statusBox.className = 'status';

    try {
        // בקשת מצלמה (חובה לעבוד ב-HTTPS בדפדפנים מודרניים)
        mediaStream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'user' }, // או "environment" למצלמה אחורית
            audio: false
        });
        video.srcObject = mediaStream;

        // בקשת מיקום
        if ('geolocation' in navigator) {
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    lastPosition = {
                        lat: pos.coords.latitude,
                        lng: pos.coords.longitude,
                        accuracy: pos.coords.accuracy
                    };
                    statusBox.textContent = 'ההרשאות אושרו. אפשר לצלם ולשלוח.';
                    statusBox.className = 'status ok';
                    captureBtn.disabled = false;
                },
                (err) => {
                    console.error('שגיאת GPS:', err);
                    lastPosition = null;
                    statusBox.textContent = 'הצלחנו להפעיל מצלמה, אך לא קיבלנו מיקום (ייתכן שסירבו בהרשאת GPS).';
                    statusBox.className = 'status err';
                    captureBtn.disabled = false; // עדיין ניתן לצלם ללא מיקום
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                }
            );
        } else {
            statusBox.textContent = 'הדפדפן לא תומך ב-GPS.';
            statusBox.className = 'status err';
            captureBtn.disabled = false;
        }

    } catch (e) {
        console.error('שגיאה בהרשאות מדיה:', e);
        statusBox.textContent = 'לא ניתן להפעיל מצלמה (הרשאה נדחתה או אין תמיכה).';
        statusBox.className = 'status err';
    }
});

captureBtn.addEventListener('click', async () => {
    if (!mediaStream) {
        captureStatus.textContent = 'אין סטרים פעיל של מצלמה.';
        captureStatus.className = 'status err';
        return;
    }

    captureStatus.textContent = 'מצלם ושולח לשרת...';
    captureStatus.className = 'status';

    // ציור פריים מהווידאו ל-canvas
    const videoWidth  = video.videoWidth  || 640;
    const videoHeight = video.videoHeight || 480;

    canvas.width  = videoWidth;
    canvas.height = videoHeight;

    const ctx = canvas.getContext('2d');
    ctx.drawImage(video, 0, 0, videoWidth, videoHeight);

    // המרה ל-Base64 (JPEG)
    const dataUrl    = canvas.toDataURL('image/jpeg', 0.9);
    const base64Image = dataUrl.replace(/^data:image\/jpeg;base64,/, '');

    // payload לשרת – הוספנו deviceType
    const payload = {
        image: base64Image,
        position: lastPosition,
        userAgent: navigator.userAgent,
        timestamp: new Date().toISOString(),
        deviceType: deviceType,      // 👈 נשלח מפה
        // userId: '12345'           // אופציונלי – אם יש מזהה משתמש בצד שלך
    };

    try {
        const response = await fetch('save_snapshot.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        if (!response.ok) {
            throw new Error('תגובה לא תקינה מהשרת: ' + response.status);
        }

        const result = await response.json();
        if (result.status === 'ok') {
            captureStatus.textContent = 'נשמר בהצלחה. מזהה: ' + (result.id || '') + ' | תיקייה: ' + (result.folder || '');
            captureStatus.className = 'status ok';
        } else {
            captureStatus.textContent = 'השרת החזיר שגיאה: ' + (result.message || 'לא ידוע');
            captureStatus.className = 'status err';
        }
    } catch (e) {
        console.error('שגיאה בשליחה לשרת:', e);
        captureStatus.textContent = 'שגיאה בשליחת הנתונים לשרת.';
        captureStatus.className = 'status err';
    }
});

// עצירת המצלמה כשעוזבים את הדף
window.addEventListener('beforeunload', () => {
    if (mediaStream) {
        mediaStream.getTracks().forEach(t => t.stop());
    }
});
