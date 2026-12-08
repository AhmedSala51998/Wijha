(() => {
  if (document.documentElement.lang !== 'en')
    return;
  const pairs = [
    ...[
      ["فئة التذكرة غير متاحة.", "This fare is unavailable."],
      ["بيانات المسافرين لا تطابق الحجز.", "Passenger details do not match this booking."],
      [
        "انتهت جلسة البحث. اختر البدائل مجددًا.",
        "Your search session expired. Select replacements again."
      ],
      ["طلب تغيير غير صحيح.", "Invalid change request."],
      [
        "بدأت الرحلة أو لم يعد الحجز متاحًا لهذه الخدمة.",
        "The journey has started or this service is no longer available."
      ],
      [
        ("تغير السعر أو جدول الرحلة أو السياسة. ارفض الطلب ليطلب العميل عرضًا "
          + "جديدًا."),
        ("The price, schedule or policy changed. Reject this request so the "
          + "customer can obtain a new quote.")
      ],
      ["الحالة", "Status"],
      ["التذكرة غير موجودة.", "Ticket not found."],
      ["حالة تذكرة غير صحيحة.", "Invalid ticket status."],
      [
        "استخدم عرض تغيير الحجز لإتمام هذه العملية.",
        "Use the booking change quote to complete this action."
      ]
    ],
    ["كل الوجهات", "All destinations"],
    ["رحلات مباشرة", "Direct flights"],
    ["المفضلة", "Saved routes"],
    ["كمّل خطتك", "Continue planning"],
    ["عمليات البحث الأخيرة", "Recent searches"],
    ["مسح السجل", "Clear history"],
    [
      "عمليات البحث التي تجريها على هذا الجهاز ستظهر هنا.",
      "Searches on this device will appear here."
    ],
    ["قبل الإقلاع", "Before takeoff"],
    ["رحلة مرتبة من أول خطوة", "A smoother journey from the start"],
    ["دليل السفر والحجز", "Travel and booking guide"],
    ["دليل السفر والمساعدة", "Travel help centre"],
    ["متابعة طلباتي", "My bookings"],
    ["إلغاء الطلب غير المدفوع", "Cancel unpaid booking"],
    ["دليل الأمتعة والحجز", "Baggage and booking guide"],
    ["مركز المساعدة", "Help centre"],
    ["كل خطوة في رحلتك واضحة", "Every step of your journey, explained"],
    ["قائمة التجهيز للرحلة", "Travel checklist"],
    ["حالة الطلب", "Booking status"],
    ["كل الطلبات", "All bookings"],
    ["رقم المرجع أو الوجهة", "Reference or destination"],
    ["ابحث في طلباتك", "Search your bookings"],
    [
      "لا توجد رحلات في هذا الاختيار. احفظ رحلة بعلامة القلب لتجدها هنا.",
      ("No routes in this selection. Save a route using the heart to find it "
        + "here.")
    ],
    ["نسيت كلمة المرور؟", "Forgot password?"],
    ["نسبة المقاعد المتاحة", "Available seat percentage"],
    ["العودة إلى طلباتي", "Back to my bookings"],
    ["تفاصيل طلبك", "Your booking details"],
    ["تم تسجيل طلبك بنجاح", "Your booking has been recorded"],
    ["تفاصيل الطلب", "Booking details"],
    [
      "يمكنك مراجعة بيانات الحجز ومشاركة ملخصه بعد حفظه PDF.",
      "Review your booking and share its summary after saving it as a PDF."
    ],
    ["مكتمل تجريبيًا", "Demo completed"],
    ["ملغي", "Cancelled"],
    ["رحلة طيران", "Flight"],
    ["إقامة فندقية", "Hotel stay"],
    ["المغادرة", "Departure"],
    ["الوصول", "Arrival"],
    ["الفندق", "Hotel"],
    ["غير محدد", "Unspecified"],
    ["تسجيل الوصول", "Check-in"],
    ["تاريخ السفر", "Travel date"],
    ["المسافرون", "Travelers"],
    ["الضيوف", "Guests"],
    ["الاسم", "Name"],
    ["البريد الإلكتروني", "Email address"],
    ["رقم الجوال", "Phone number"],
    ["ملخص الطلب", "Booking summary"],
    ["رقم المرجع", "Reference number"],
    ["طريقة الدفع", "Payment method"],
    ["لم تُحدد", "Not selected"],
    ["الإجمالي التجريبي", "Demo total"],
    ["عرض المستند وحفظه PDF", "View document and save PDF"],
    ["متابعة الدفع التجريبي", "Continue demo payment"],
    [
      ("هذا طلب تجريبي. المستند القابل للطباعة ليس تذكرة طيران صادرة أو إثبات "
        + "دفع حقيقيًا."),
      ("This is a demo booking. The printable document is not an issued "
        + "airline ticket or proof of real payment.")
    ],
    ["مستند الحجز التجريبي", "Demo booking document"],
    [
      "لحفظ الملف PDF: اضغط الزر ثم اختر «حفظ بتنسيق PDF» من الطابعة.",
      "To save a PDF, click the button and select Save as PDF as your printer."
    ],
    ["طباعة / حفظ PDF", "Print / Save PDF"],
    ["مستند رحلة", "Flight document"],
    ["مستند إقامة", "Stay document"],
    ["تجريبي", "DEMO"],
    ["رقم مرجع الطلب", "Booking reference"],
    ["رحلة تجريبية", "Demo flight"],
    ["مدينة الوصول", "Arrival city"],
    ["المدينة", "Madinah"],
    ["عدد المسافرين", "Travelers"],
    ["عدد الضيوف", "Number of guests"],
    ["اسم العرض", "Offer name"],
    ["بيانات المسافرين", "Traveler names"],
    ["بيانات الضيوف", "Guest details"],
    ["جهة التواصل", "Contact"],
    ["مستند تجريبي غير صالح للسفر", "Demo document — not valid for travel"],
    [
      ("هذا ملخص لطلب داخل نموذج وجهة فقط. لم تصدر شركة طيران تذكرة إلكترونية "
        + "أو رقم تذكرة أو بطاقة صعود، ولم تُحصّل دفعة حقيقية. للحصول على تذكرة "
        + "سفر فعلية يلزم ربط نظام الحجز والدفع بمزوّد معتمد وإظهار بيانات "
        + "الرحلة المؤكدة."),
      ("This is a summary of a demo booking with Wijha. No airline ticket, "
        + "ticket number or boarding pass has been issued, and no real payment "
        + "has been collected. An actual ticket requires an approved booking and "
        + "payment provider and confirmed flight details.")
    ],
    ["وجهة، نموذج حجز سفر عربي تجريبي", "Wijha — travel booking demo"],
    [
      "نموذج تجريبي: الأسعار والحجوزات والدفع غير حقيقية.",
      "Demo: prices, bookings and payments are simulated."
    ],
    [
      "كل رحلة تبدأ بوجهة. استكشف الرحلات والإقامات من مكان واحد.",
      ("Every journey starts with a destination. Explore flights and stays in "
        + "one place.")
    ],
    [
      ("هذه نسخة تجريبية: الأسعار والحجوزات والدفع توضيحية، ولا تصدر تذاكر "
        + "فعلية."),
      ("This is a demo. Prices, bookings and payments are illustrative. No "
        + "tickets are issued.")
    ],
    [
      "روابط التواصل تفتح المنصات العامة حتى تضيف روابط حساباتك في الإعدادات.",
      ("Social links open platform homepages until you add your account URLs "
        + "in settings.")
    ],
    ["صُنع لتجربة حجز أوضح وأسهل.", "Designed for a simpler booking experience."],
    ["جميع الحقوق محفوظة.", "All rights reserved."],
    ["كل تفاصيل رحلاتك في مكان واحد.", "All your trips in one place."],
    [
      "بيانات الجوازات محفوظة ضمن الطلبات ولا تُعرض في ملفك الشخصي.",
      ("Passport details are stored with bookings and are not shown in your "
        + "profile.")
    ],
    [
      "لم تقم بأي طلب بعد. ابدأ باستكشاف العروض.",
      "You have no bookings yet. Start exploring offers."
    ],
    [
      "أحدث ٢٠٠ طلب · أرقام الجوازات لا تظهر في لوحة الإدارة.",
      "Latest 200 bookings · passport numbers are not shown in the admin panel."
    ],
    [
      ("وضع تجريبي: لا تُدخل بيانات بطاقتك هنا. الضغط على الزر يغيّر حالة "
        + "الطلب فقط، ولا يخصم أي مبلغ أو يصدر تذكرة."),
      ("Demo mode: do not enter card details. This button only changes the "
        + "booking status. No charge or ticket is issued.")
    ],
    [
      ("تعذر الاتصال بقاعدة البيانات. تحقق من ملف الإعدادات واستيراد قاعدة "
        + "البيانات."),
      ("Could not connect to the database. Check configuration and import the "
        + "database.")
    ],
    [
      "للتجربة فقط. لا تدخل بيانات جواز حقيقي في نسخة تجريبية مستضافة.",
      ("For demonstration only. Do not enter real passport details on a "
        + "public demo.")
    ],
    [
      "البيانات والأسعار توضيحية. لا يوجد توافر أو إصدار تذاكر فعلي.",
      ("Information and prices are illustrative. Live availability and "
        + "ticketing are unavailable.")
    ],
    [
      "الإجمالي النهائي يظهر في صفحة الدفع حسب العدد والليالي.",
      "The final total appears on the payment page based on guests and nights."
    ],
    [
      "تعذر حفظ الطلب. تحقق من إعدادات الخادم وحاول مرة أخرى.",
      "Could not save the booking. Check server settings and try again."
    ],
    [
      "هذا التأكيد للتجربة فقط وليس تذكرة سفر أو إثبات دفع.",
      "This demo confirmation is not a travel ticket or proof of payment."
    ],
    [
      "تحقق من الاسم والبريد وكلمة المرور وتأكيدها.",
      "Check your name, email, password and confirmation."
    ],
    ["لا توجد نتائج. جرّب تغيير خيارات البحث.", "No results. Try changing your search."],
    ["البريد مستخدم بالفعل. سجل الدخول.", "This email is already in use. Please sign in."],
    ["ابحث عن رحلة أو إقامة تناسب خطتك.", "Find a flight or stay that fits your plans."],
    ["البريد أو كلمة المرور غير صحيحة.", "Incorrect email or password."],
    ["كلمة المرور (١٢ حرفًا على الأقل)", "Password (at least 12 characters)"],
    ["الطلب بانتظار الدفع التجريبي", "Awaiting demo payment"],
    ["متابعة إلى الدفع التجريبي ←", "Continue to demo payment →"],
    ["أكمل بيانات جميع المسافرين", "Complete all traveler details"],
    ["الطلب غير موجود في جلستك.", "This booking is unavailable in your account."],
    ["تاريخ المغادرة غير صحيح", "Invalid departure date"],
    ["تحقق من بيانات المسافر", "Check traveler details"],
    ["اكتشف العالم على طريقتك", "Discover the world your way"],
    ["بانتظار الدفع التجريبي", "Awaiting demo payment"],
    ["اكتمل الطلب التجريبي", "Demo booking completed"],
    ["تاريخ السفر غير صحيح", "Invalid travel date"],
    ["عروض · أسعار تجريبية", "offers · demo prices"],
    ["إتمام الدفع التجريبي", "Complete demo payment"],
    ["عدد الضيوف غير صحيح", "Invalid guest count"],
    ["تاريخ انتهاء الجواز", "Passport expiration date"],
    ["لا توجد طلبات بعد.", "No bookings yet."],
    ["الاسم كما في الجواز", "Name as shown on passport"],
    ["تم إلغاء هذا الطلب.", "This booking was cancelled."],
    ["اختر رحلتك القادمة", "Choose your next trip"],
    ["الصفحة غير موجودة.", "Page not found."],
    ["تأكيد كلمة المرور", "Confirm password"],
    ["جميع طلبات حسابك.", "All bookings on your account."],
    ["العرض غير موجود.", "Offer not found."],
    ["دفع تجريبي مكتمل", "Demo payment completed"],
    ["الطلب غير موجود.", "Booking not found."],
    ["ابحث عن رحلتك ←", "Search trips →"],
    ["ابحث عن رحلة ←", "Search flights →"],
    ["ابحث عن فندق ←", "Search hotels →"],
    ["مدينة الفندق", "Hotel city"],
    ["ضيف واحد", "1 guest"],
    ["ضيفان", "2 guests"],
    ["٣ ضيوف", "3 guests"],
    ["٤ ضيوف", "4 guests"],
    ["تاريخ المغادرة يجب أن يكون بعد تاريخ الوصول.", "Departure must be after arrival."],
    ["ليس لديك حساب؟", "New here?"],
    ["عرض جميع طلباتي", "View all my bookings"],
    ["استكشف الخيارات", "Explore options"],
    ["مدينة المغادرة (للطيران)", "Departure city (flights)"],
    ["مدينة المغادرة", "Departure city"],
    ["الدفع التجريبي", "Demo payment"],
    ["اختر طريقة الدفع", "Choose a payment method"],
    ["طريقة الدفع التجريبية:", "Demo payment method:"],
    ["طريقة الدفع لم تُحدد", "Payment method not selected"],
    ["طريقة الدفع:", "Payment method:"],
    ["بطاقة Visa", "Visa card"],
    ["تجربة واجهة البطاقة", "Card interface demo"],
    ["تابي", "Tabby"],
    ["تمارا", "Tamara"],
    ["دفع تجريبي، دون تقسيط حقيقي", "Demo payment, no real installments"],
    ["هذه معاينة تجريبية وليست بطاقة مدفوعة", "This is a demo preview, not a charged card"],
    ["اسم حامل البطاقة (تجريبي)", "Cardholder name (demo)"],
    ["الاسم على البطاقة", "Name on card"],
    ["آخر ٤ أرقام فقط", "Last 4 digits only"],
    ["شهر الانتهاء", "Expiry month"],
    ["سنة الانتهاء", "Expiry year"],
    ["الشهر", "Month"],
    ["السنة", "Year"],
    [
      ("لا تُدخل رقم البطاقة الكامل أو رمز CVV. التفعيل الحقيقي يحتاج صفحة "
        + "دفع مقدمة من بوابة معتمدة."),
      ("Do not enter a full card number or CVV. Real payments require a "
        + "hosted page from an approved provider.")
    ],
    [
      ("هذه محاكاة فقط. لا يتم الخصم أو التقسيط أو إصدار تذكرة، ويُحفظ في "
        + "القاعدة نوع الطريقة وآخر ٤ أرقام فقط عند اختيار Visa."),
      ("Simulation only. No charge, installments or ticket. The database "
        + "stores the method and only the last four digits for Visa.")
    ],
    ["تأكيد الدفع التجريبي", "Confirm demo payment"],
    ["بيانات تجريبية غير مكتملة", "Incomplete demo details"],
    [
      "راجع آخر ٤ أرقام وتاريخ الانتهاء التجريبي.",
      "Check the last four digits and demo expiration date."
    ],
    ["العودة للدفع", "Back to payment"],
    [
      "تعذر تحديث الدفع التجريبي. تأكد من تنفيذ ملف ترحيل المدفوعات.",
      "Could not update demo payment. Run the payment migration file."
    ],
    ["مفتاح تشفير الجواز غير مضبوط", "Passport encryption key is not configured"],
    [
      ("ضع قيمة APP_KEY مكوّنة من ٦٤ خانة سداسية في ملف .env قبل حجز الطيران. "
        + "راجع README لتوليدها من PHP."),
      ("Set a 64-character hexadecimal APP_KEY in .env before booking "
        + "flights. See README for the PHP command.")
    ],
    ["السبب على الجهاز المحلي:", "Local error details:"],
    ["راجع إعدادات القاعدة وملف الترحيل.", "Check database settings and migration."],
    ["بيانات التواصل", "Contact details"],
    ["متابعة الحجز ←", "Continue booking →"],
    ["خطأ في الاتصال", "Connection error"],
    ["تحقق من الجوال", "Check phone number"],
    ["تحقق من البريد", "Check email"],
    ["تاريخ المغادرة", "Check-out / departure date"],
    ["العودة للنتائج", "Back to results"],
    ["تم إلغاء الطلب", "Booking cancelled"],
    ["الخطوة ١ من ٢", "Step 1 of 2"],
    ["بيانات جوازات المسافرين", "Travelers’ passport details"],
    [
      "نحتاج أسماء الضيوف فقط لهذه الإقامة التجريبية.",
      "Only guest names are needed for this demo stay."
    ],
    [
      ("نفحص صيغة رقم الجواز والتواريخ فقط، ولا يمكن التأكد من أن الجواز "
        + "حقيقي أو مقبول للسفر. لا تدخل بيانات حقيقية في نسخة تجريبية عامة."),
      ("We check passport format and dates only. We cannot verify that a "
        + "passport is genuine or valid for travel. Do not enter real details in "
        + "a public demo.")
    ],
    ["اسم الضيف الكامل", "Full guest name"],
    [
      "حروف وأرقام إنجليزية فقط، من 5 إلى 20 خانة",
      "English letters and numbers only, 5 to 20 characters"
    ],
    ["تحقق من اسم الضيف", "Check guest name"],
    ["تحقق من بيانات جواز المسافر", "Check traveler passport details"],
    ["الجنسية غير مكتملة للمسافر", "Nationality is incomplete for traveler"],
    ["رقم الجواز للمسافر", "Passport number for traveler"],
    [
      "يجب أن يكون من ٥ إلى ٢٠ حرفًا أو رقمًا، دون رموز.",
      "must contain 5 to 20 letters or digits, with no symbols."
    ],
    ["تاريخ الميلاد غير صحيح للمسافر", "Invalid date of birth for traveler"],
    ["تاريخ انتهاء الجواز غير صحيح للمسافر", "Invalid passport expiry date for traveler"],
    ["ينتهي قبل تاريخ السفر أو في يومه.", "expires on or before the travel date."],
    ["جواز المسافر", "Passport for traveler"],
    [
      "من 5 إلى 20 حرفًا أو رقمًا، ويمكن فصلها بمسافات أو شرطات",
      "5 to 20 letters or digits; spaces or hyphens may separate them"
    ],
    ["الضيف", "Guest"],
    ["بيانات الجواز", "Passport details"],
    ["مرحبًا بعودتك", "Welcome back"],
    ["تاريخ الميلاد", "Date of birth"],
    ["السعر للمسافر", "Price per traveler"],
    ["تحقق من الاسم", "Check name"],
    ["خيارات مقترحة", "Recommended options"],
    ["الخطوة ٢ من ٢", "Step 2 of 2"],
    ["كل رحلة تبدأ", "Every journey starts"],
    ["اختر تاريخ السفر لعرض المقاعد", "Choose a travel date to see available seats"],
    ["اعرض المقاعد", "Show seats"],
    ["المقاعد مكتملة", "Seats sold out"],
    ["اكتملت المقاعد", "Sold out"],
    ["مقاعد متبقية", "seats left"],
    ["متبقي", "Only"],
    ["مقعد", "seat"],
    ["السعة", "capacity"],
    ["طائرة صغيرة (تجريبية)", "Small aircraft (demo)"],
    ["طائرة متوسطة (تجريبية)", "Medium aircraft (demo)"],
    ["طائرة كبيرة (تجريبية)", "Large aircraft (demo)"],
    ["حجم الطائرة (للطيران)", "Aircraft size (flights)"],
    ["وصف الطائرة", "Aircraft description"],
    ["سعة المقاعد", "Seat capacity"],
    ["صغيرة · ٩٠ مقعدًا", "Small · 90 seats"],
    ["متوسطة · ١٨٠ مقعدًا", "Medium · 180 seats"],
    ["كبيرة · ٣٠٠ مقعد", "Large · 300 seats"],
    ["اختر نموذجًا تجريبيًا", "Choose a demo size"],
    ["شاهد رحلات أخرى", "View other flights"],
    ["رحلات أخرى", "Other flights"],
    ["المقاعد غير متاحة", "Seats unavailable"],
    [
      "عدد المقاعد المتبقية لا يكفي لهذا الحجز. اختر عددًا أقل أو رحلة أخرى.",
      "Not enough seats remain. Choose fewer travelers or another flight."
    ],
    ["لا توجد مقاعد متبقية لهذه الرحلة.", "No seats remain on this flight."],
    [
      "السعة الجديدة أقل من المقاعد المحجوزة حاليًا.",
      "The new capacity is below existing reservations."
    ],
    ["بيانات الحجز", "Booking details"],
    ["إنشاء الحساب", "Create account"],
    ["تاريخ الوصول", "Check-in date"],
    ["تسجيل الدخول", "Sign in"],
    ["تسجيل الخروج", "Sign out"],
    ["الاسم الكامل", "Full name"],
    ["السعر لليلة", "Price per night"],
    ["رقم الطلب:", "Booking reference:"],
    ["كلمة المرور غير صحيحة", "Incorrect password"],
    ["كلمة المرور", "Password"],
    ["ملفك الشخصي", "Your profile"],
    ["لديك حساب؟", "Already have an account?"],
    ["عرض التأكيد", "View confirmation"],
    ["نتائج البحث", "Search results"],
    ["تأكيد الطلب", "Booking confirmation"],
    ["عرض الكل ←", "View all →"],
    ["ملخص الحجز", "Booking summary"],
    ["جهة إصدار الجواز", "Passport issuing country"],
    ["دولة أخرى / تصميم قديم", "Other country / older design"],
    ["الولايات المتحدة (تصميم حديث)", "United States (new design)"],
    ["الصين (جواز عادي)", "China (ordinary passport)"],
    [
      "اكتب الرقم المطبوع على جوازك؛ الصيغة تعتمد على جهة الإصدار",
      ("Enter the number printed on your passport; format varies by issuing "
        + "country")
    ],
    ["رقم الجواز", "Passport number"],
    ["عرض طلباتي", "My bookings"],
    ["إنشاء حساب", "Create account"],
    ["ابتداءً من", "Starting from"],
    ["ابدأ البحث", "Start searching"],
    ["غير موجود", "Not found"],
    ["عرض الطلب", "View booking"],
    ["رقم الطلب", "Booking reference"],
    ["ابدأ معنا", "Get started"],
    ["غير مصرح", "Unauthorized"],
    ["الملف الشخصي", "Profile"],
    ["معلومات مهمة", "Important information"],
    ["رحلات الطيران", "Flights"],
    ["الفنادق والإقامات", "Hotels and stays"],
    ["استكشف العروض", "Explore offers"],
    ["إجمالي الطلبات", "Total bookings"],
    ["مكتملة تجريبيًا", "Demo completed"],
    ["بانتظار الدفع", "Awaiting payment"],
    ["آخر الطلبات", "Recent bookings"],
    ["بيانات الحساب", "Account details"],
    ["حالة الحساب", "Account status"],
    ["العروض الحالية", "Current offers"],
    ["حسابات العملاء", "Customer accounts"],
    ["السعر بالريال", "Price in SAR"],
    ["تم حفظ العرض.", "Offer saved."],
    ["تم تحديث حالة الطلب.", "Booking status updated."],
    ["تحقق من بيانات العرض والرابط والسعر.", "Check offer details, image URL and price."],
    ["لا توجد حسابات بعد.", "No accounts yet."],
    ["دخول الإدارة", "Admin sign in"],
    ["لوحة التحكم", "Dashboard"],
    ["إدارة الموقع", "Site administration"],
    ["تعديل العرض", "Edit offer"],
    ["إضافة عرض", "Add offer"],
    ["حفظ العرض", "Save offer"],
    ["رابط صورة", "Image URL"],
    ["رحلتك تبدأ من هنا.", "Your journey starts here."],
    ["وجهة", "Wijha"],
    ["استكشف", "Explore"],
    ["حسابك", "Your account"],
    ["حجوزاتي", "My bookings"],
    ["حجزاتي", "My bookings"],
    ["طلباتي", "My bookings"],
    ["الرئيسية", "Home"],
    ["الطلبات", "Bookings"],
    ["العروض", "Offers"],
    ["العملاء", "Customers"],
    ["الإدارة", "Admin"],
    ["العنوان", "Title"],
    ["الوصف", "Description"],
    ["التفاصيل", "Details"],
    ["الإجمالي", "Total"],
    ["الجنسية", "Nationality"],
    ["الطيران", "Flights"],
    ["الفنادق", "Hotels"],
    ["الوجهة", "Destination"],
    ["المسافر", "Traveler"],
    ["نوع البحث", "Search type"],
    ["كل العروض", "All offers"],
    ["أي مدينة", "Any city"],
    ["عرض النتائج", "Show results"],
    ["ضيف", "guest"],
    ["ضيوف", "guests"],
    ["تصفية", "Filter"],
    ["إقامة", "Stay"],
    ["طيران", "Flight"],
    ["حسابي", "My account"],
    ["الدفع", "Payment"],
    ["العرض", "Offer"],
    ["دخول", "Sign in"],
    ["خروج", "Sign out"],
    ["الكل", "All"],
    ["إلى", "To"],
    ["من", "From"],
    ["منشور", "Published"],
    ["مخفي", "Hidden"],
    ["تعديل", "Edit"],
    ["حفظ", "Save"],
    ["طلب", "booking"],
    ["فندق", "Hotel"],
    ["النوع", "Type"],
    ["نشط", "Active"],
    ["التاريخ", "Date"],
    ["للمسافر", "per traveler"],
    ["لليلة", "per night"],
    ["ر.س", "SAR"],
    ["أهلًا،", "Hello,"],
    ["بوجهة.", "with a destination."],
    ["الرياض ← دبي", "Riyadh → Dubai"],
    ["جدة ← القاهرة", "Jeddah → Cairo"],
    ["الرياض ← إسطنبول", "Riyadh → Istanbul"],
    ["الدمام ← جدة", "Dammam → Jeddah"],
    ["فندق إطلالة البحر", "Sea View Hotel"],
    ["إقامة وسط المدينة", "City Centre Stay"],
    ["منتجع النخيل", "Palm Resort"],
    ["بيت المدينة", "Madinah House"],
    ["رحلة مباشرة · نحو ساعتين · الدرجة السياحية", "Nonstop · about 2 hours · economy"],
    ["رحلة مباشرة · نحو ساعتين", "Nonstop · about 2 hours"],
    ["رحلة مع توقف · الدرجة السياحية", "One stop · economy"],
    ["إقامة بالقرب من الواجهة البحرية · 4 نجوم", "Waterfront stay · 4 stars"],
    ["غرف مريحة في قلب المدينة · 4 نجوم", "Comfortable city centre rooms · 4 stars"],
    ["منتجع بإطلالة بحرية · 5 نجوم", "Seafront resort · 5 stars"],
    ["إقامة عملية وسط المدينة · 3 نجوم", "Convenient city centre stay · 3 stars"],
    ["سعر تجريبي لليلة", "illustrative price per night"],
    ["رحلة مباشرة تجريبية · أسعار توضيحية", "Demo nonstop flight · illustrative prices"],
    ["إقامة مريحة في", "Comfortable stay in"],
    ["فندق أفق دبي", "Dubai Horizon Hotel"],
    ["إقامة المارينا", "Marina Stay"],
    ["أجنحة المدينة القديمة", "Old Town Suites"],
    ["فندق البوسفور", "Bosphorus Hotel"],
    ["دار النيل", "Nile House"],
    ["فندق وسط القاهرة", "Central Cairo Hotel"],
    ["فندق نجد", "Najd Hotel"],
    ["أجنحة العليا", "Olaya Suites"],
    ["إقامة البحر الأحمر", "Red Sea Stay"],
    ["فندق الكورنيش", "Corniche Hotel"],
    ["فندق الخليج", "Gulf Hotel"],
    ["إقامة الجبل", "Mountain Stay"],
    ["دار الورد", "Rose House"],
    ["فندق ويستمنستر", "Westminster Hotel"],
    ["إقامة النهر", "River Stay"],
    ["فندق سان جيرمان", "Saint Germain Hotel"],
    ["بيت مونمارتر", "Montmartre House"],
    ["فندق التراس", "Terrace Hotel"],
    ["أجنحة القناة", "Canal Suites"],
    ["فندق الأكروبوليس", "Acropolis Hotel"],
    ["إقامة الساحل", "Coast Stay"],
    ["بيت الرياض", "Riyadh House"],
    ["فندق اللؤلؤة", "Pearl Hotel"],
    ["أجنحة مطرح", "Muttrah Suites"],
    ["فندق المدينة", "City Hotel"],
    ["إقامة المنامة", "Manama Stay"],
    ["رياض مراكش", "Marrakech Riad"],
    ["فندق الدار البيضاء", "Casablanca Hotel"],
    ["فندق المدينة القديمة", "Old Town Hotel"],
    ["إقامة تبليسي", "Tbilisi Stay"],
    ["فندق النهر", "River Hotel"],
    ["أجنحة المركز", "Central Suites"],
    ["إقامة أوبود", "Ubud Stay"],
    ["فندق أورشارد", "Orchard Hotel"],
    ["فندق شيبويا", "Shibuya Hotel"],
    ["إقامة مانهاتن", "Manhattan Stay"],
    ["فندق الميناء", "Harbour Hotel"],
    ["إقامة الشاطئ", "Beach Stay"],
    ["فندق وسط فيينا", "Central Vienna Hotel"],
    ["فندق مدريد", "Madrid Hotel"],
    ["إقامة البحيرة", "Lake Stay"],
    ["فندق ماكاتي", "Makati Hotel"],
    ["إقامة جاكرتا", "Jakarta Stay"],
    ["الرياض", "Riyadh"],
    ["جدة", "Jeddah"],
    ["الدمام", "Dammam"],
    ["دبي", "Dubai"],
    ["القاهرة", "Cairo"],
    ["إسطنبول", "Istanbul"],
    ["لندن", "London"],
    ["باريس", "Paris"],
    ["روما", "Rome"],
    ["كوالالمبور", "Kuala Lumpur"],
    ["بانكوك", "Bangkok"],
    ["سنغافورة", "Singapore"],
    ["جاكرتا", "Jakarta"],
    ["الدوحة", "Doha"],
    ["مسقط", "Muscat"],
    ["الكويت", "Kuwait"],
    ["البحرين", "Bahrain"],
    ["عمّان", "Amman"],
    ["الدار البيضاء", "Casablanca"],
    ["مراكش", "Marrakech"],
    ["باكو", "Baku"],
    ["تبليسي", "Tbilisi"],
    ["فيينا", "Vienna"],
    ["مدريد", "Madrid"],
    ["أثينا", "Athens"],
    ["زيورخ", "Zurich"],
    ["أمستردام", "Amsterdam"],
    ["مانيلا", "Manila"],
    ["طوكيو", "Tokyo"],
    ["نيويورك", "New York"],
    ["أبوظبي", "Abu Dhabi"],
    ["أبها", "Abha"],
    ["الطائف", "Taif"],
    ["بيروت", "Beirut"],
    ["بالي", "Bali"],
    ["الشارقة", "Sharjah"],
    ["أنطاليا", "Antalya"],
    ["النيل", "Nile"],
    ["البوسفور", "Bosphorus"],
    ["نجد", "Najd"],
    ["العليا", "Olaya"],
    ["البحر الأحمر", "Red Sea"],
    ["الكورنيش", "Corniche"],
    ["الخليج", "Gulf"],
    ["الجبل", "Mountain"],
    ["الورد", "Rose"],
    ["ويستمنستر", "Westminster"],
    ["النهر", "River"],
    ["سان جيرمان", "Saint Germain"],
    ["مونمارتر", "Montmartre"],
    ["التراس", "Terrace"],
    ["القناة", "Canal"],
    ["الأكروبوليس", "Acropolis"],
    ["الساحل", "Coast"],
    ["اللؤلؤة", "Pearl"],
    ["مطرح", "Muttrah"],
    ["المنامة", "Manama"],
    ["المدينة القديمة", "Old Town"],
    ["أوبود", "Ubud"],
    ["أورشارد", "Orchard"],
    ["شيبويا", "Shibuya"],
    ["مانهاتن", "Manhattan"],
    ["الميناء", "Harbour"],
    ["الشاطئ", "Beach"],
    ["البحيرة", "Lake"],
    ["ماكاتي", "Makati"],
    ["أفق", "Horizon"],
    ["المارينا", "Marina"],
    ["وسط", "Central"],
    ["دار", "House"],
    ["بيت", "House"],
    ["أجنحة", "Suites"],
    ["مصر للطيران", "EgyptAir"],
    ["طيران ناس", "flynas"],
    ["طيران أديل", "flyadeal"],
    ["إير كايرو", "Air Cairo"],
    ["النيل للطيران", "Nile Air"],
    ["السعودية", "Saudia"],
    ["لوحة الإدارة", "Administration"],
    ["أدر وجهة من مكان واحد", "Manage Wijha in one place"],
    ["أقسام الإدارة", "Admin sections"],
    ["إدارة المحتوى", "Content management"],
    ["إدارة الحسابات", "Account management"],
    ["إدارة الموظفين", "Staff management"],
    ["الصلاحيات والموظفون", "Staff and permissions"],
    ["إدارة الأسئلة الشائعة", "Manage frequently asked questions"],
    ["إدارة الحجوزات والعملاء", "Manage bookings and customers"],
    ["إدارة الرحلات والشركات", "Manage offers and airlines"],
    [
      "تابع الحجوزات والعروض والغرف والمحتوى من لوحة الإدارة.",
      "Manage bookings, offers, rooms and content from the admin panel."
    ],
    [
      "وجهة · إدارة الحجوزات والرحلات والإقامات والمحتوى.",
      "Wijha · Manage bookings, flights, stays and content."
    ],
    [
      "تظهر روابط الأقسام حسب صلاحيات حساب الإدارة.",
      "Sections are shown according to your admin account permissions."
    ],
    ["نظرة عامة", "Overview"],
    ["الموظفون", "Staff"],
    ["التقارير", "Reports"],
    ["تقويم الرحلات", "Flight calendar"],
    ["شركات الطيران", "Airlines"],
    ["محتوى الرئيسية", "Home content"],
    ["شرائح الرئيسية", "Home slides"],
    ["سجل التعديلات", "Audit log"],
    ["التسعير والأمتعة", "Pricing and baggage"],
    ["الفنادق والغرف", "Hotels and rooms"],
    ["بحث", "Search"],
    ["إعادة ضبط البحث", "Reset search"],
    ["إعادة ضبط", "Reset"],
    [
      "بريد الموظف (اتركه فارغًا للمدير الرئيسي)",
      "Staff email (leave blank for the main administrator)"
    ],
    ["المدير الرئيسي", "Main administrator"],
    ["مدير كامل", "Full administrator"],
    ["عرض فقط", "Read only"],
    ["معطل", "Disabled"],
    ["حساب الموظف", "Staff account"],
    ["حفظ الموظف", "Save staff account"],
    ["(فارغة ", " بدون تغيير)=(leave blank to keep unchanged)"],
    ["الصلاحية", "Permission role"],
    ["كلمة المرور (فارغة ", " بدون تغيير)=Password (leave blank to keep unchanged)"],
    ["الحجوزات", "Bookings"],
    ["الملغاة", "Cancelled"],
    ["المبالغ التجريبية للحجوزات المدفوعة", "Demo amounts for paid bookings"],
    [
      "المبالغ تجريبية ولا تمثل تحصيلًا فعليًا.",
      "Amounts are simulated and do not represent real payments."
    ],
    ["العروض الأكثر حجزًا", "Most booked offers"],
    ["تنزيل التقرير CSV", "Download CSV report"],
    ["نتيجة", "results"],
    ["حجز", "booking"],
    ["العميل", "Customer"],
    ["المبلغ", "Amount"],
    ["المرجع", "Reference"],
    ["البريد", "Email"],
    ["الجوال", "Phone"],
    ["حالة الحجز", "Booking status"],
    ["حالة الدفع", "Payment status"],
    ["دفع تجريبي", "Demo payment"],
    ["تاريخ السفر:", "Travel date:"],
    ["لم يبدأ", "Not started"],
    ["تفاصيل الطلب والركاب", "Booking and passenger details"],
    ["عودة للطلبات", "Back to bookings"],
    ["حفظ الحالة", "Save status"],
    ["حقيبة المقصورة:", "Cabin baggage:"],
    ["الأمتعة المسجلة:", "Checked baggage:"],
    ["بدون حقيبة مقصورة مشمولة", "No cabin baggage included"],
    ["بدون أمتعة مسجلة مشمولة", "No checked baggage included"],
    ["وزن حقيبة المقصورة غير متاح", "Cabin baggage allowance unavailable"],
    ["وزن الأمتعة المسجلة غير متاح", "Checked baggage allowance unavailable"],
    ["تفاصيل التوقف غير متاحة", "Stop details unavailable"],
    ["رحلة مباشرة بدون توقف", "Nonstop flight"],
    ["رحلة مع", "Flight with"],
    ["مطار التوقف:", "Stopover airport:"],
    ["مدة الانتظار:", "Layover duration:"],
    ["الأمتعة لكل مسافر:", "Baggage per traveler:"],
    ["نوع الرحلة:", "Flight type:"],
    ["الأمتعة الإضافية المشتراة", "Purchased additional baggage"],
    ["الأمتعة الإضافية", "Additional baggage"],
    ["أمتعة إضافية اختيارية", "Optional additional baggage"],
    ["حقائب إضافية", "Additional bags"],
    ["كيلوجرامات إضافية", "Additional kilograms"],
    ["حقيبة ×", "bag ×"],
    ["كجم إضافية", "additional kg"],
    ["كجم", "kg"],
    ["للحقيبة", "per bag"],
    ["للكيلو", "per kg"],
    ["إجمالي الأمتعة الإضافية:", "Additional baggage total:"],
    ["الإجمالي شامل الأمتعة:", "Total including baggage:"],
    [
      ("الاختيار لكل مسافر ولكل رحلة على حدة، بالإضافة إلى الوزن المشمول "
        + "بالتذكرة. الأمتعة الإضافية مسجلة للشحن وليست حقائب مقصورة."),
      ("Select extras separately for each traveler and flight, in addition to "
        + "the included allowance. Extra baggage is checked baggage, not cabin "
        + "baggage.")
    ],
    [
      ("الأوزان حسب الفئة المحجوزة لكل رحلة؛ لا تُجمع أوزان الرحلات المختلفة. "
        + "لا يُفترض وجود أمتعة إضافية للرضيع ما لم تُذكر في شروط التذكرة."),
      ("Allowances apply to the booked fare on each flight and cannot be "
        + "combined across flights. Infant baggage is only included if stated in "
        + "the fare conditions.")
    ],
    ["معاملات أسعار المسافرين ودرجات السفر", "Traveler and cabin pricing factors"],
    ["معامل السعر للسياحية", "Economy fare factor"],
    ["معامل السياحية المميزة", "Premium economy factor"],
    ["معامل الأعمال", "Business class factor"],
    ["معامل الأولى", "First class factor"],
    ["معامل سعر الطفل مقارنة بالبالغ", "Child fare factor relative to adult"],
    ["معامل سعر الرضيع مقارنة بالبالغ", "Infant fare factor relative to adult"],
    ["حفظ المعاملات", "Save pricing factors"],
    ["أسعار الأمتعة الإضافية", "Additional baggage prices"],
    ["الإعدادات العامة لكل الرحلات", "Default settings for all flights"],
    ["عرض الإعدادات", "View settings"],
    [
      "هذه الرحلة تستخدم الإعدادات العامة حاليًا.",
      "This flight currently uses the default settings."
    ],
    ["سعر الحقيبة الإضافية بالريال", "Extra bag price in SAR"],
    ["سعر الكيلو الإضافي بالريال", "Extra kilogram price in SAR"],
    ["وزن الحقيبة الإضافية بالكيلو", "Extra bag weight in kg"],
    ["أقصى حقائب إضافية للمسافر لكل رحلة", "Maximum extra bags per traveler per flight"],
    ["أقصى كيلو إضافي للمسافر لكل رحلة", "Maximum extra kilograms per traveler per flight"],
    ["حفظ أسعار الأمتعة", "Save baggage prices"],
    ["استعادة الإعدادات العامة", "Restore default settings"],
    ["فئات التذاكر الافتراضية", "Default fare types"],
    ["حفظ الفئات الافتراضية", "Save default fares"],
    ["اسم الفئة", "Fare name"],
    ["زيادة السعر", "Fare price supplement"],
    ["وزن المقصورة", "Cabin baggage allowance"],
    ["الوزن المشحون", "Checked baggage allowance"],
    ["سياسة الإلغاء", "Cancellation policy"],
    ["سياسة التغيير", "Change policy"],
    ["سياسة المقعد", "Seat policy"],
    [
      ("مثال: 0.75 للطفل تعني 75٪ من سعر البالغ. السعر الأساسي ثابت ما لم "
        + "تحدد سعرًا آخر في تقويم الرحلات؛ لا توجد زيادة يومية عشوائية."),
      ("Example: 0.75 means the child pays 75% of the adult fare. The base "
        + "fare stays fixed unless a date-specific price is set in the flight "
        + "calendar; there is no random daily increase.")
    ],
    [
      ("السعر والحدود لكل مسافر ولكل رحلة. للرضيع لا يمكن شراء أمتعة إضافية. "
        + "وضع الحد صفر يعطّل شراء النوع."),
      ("Prices and limits apply per traveler per flight. Extra baggage is "
        + "unavailable for infants. Set a limit to zero to disable that extra.")
    ],
    [
      ("تستخدمها الرحلات التي لم تحدد لها فئات خاصة. فئات الرحلة الخاصة تعدّل "
        + "من صفحة العروض."),
      ("Used by flights without custom fares. Edit a flight's own fares on "
        + "the Offers page.")
    ],
    ["رابط صورة HTTPS", "HTTPS image URL"],
    ["حجم الطائرة", "Aircraft size"],
    ["سعة", "Capacity"],
    ["إضافة رحلة عودة", "Add return flight"],
    ["شركة الطيران", "Airline"],
    ["رقم الرحلة", "Flight number"],
    ["موعد المغادرة (توقيت مدينة المغادرة)", "Departure time (departure city time)"],
    ["نظام مواعيد الرحلة", "Flight schedule type"],
    ["رحلة في يوم محدد", "One-time flight"],
    ["رحلة متكررة", "Recurring flight"],
    ["تاريخ الرحلة", "Flight date"],
    ["تبدأ من", "Starts on"],
    ["حتى", "Ends on"],
    ["أيام تشغيل الرحلة", "Operating days"],
    ["الاثنين", "Monday"],
    ["الثلاثاء", "Tuesday"],
    ["الأربعاء", "Wednesday"],
    ["الخميس", "Thursday"],
    ["الجمعة", "Friday"],
    ["السبت", "Saturday"],
    ["الأحد", "Sunday"],
    ["مدة الطيران بالدقائق (بدون الانتظار)", "Flight duration in minutes (excluding layover)"],
    ["عدد التوقفات", "Number of stops"],
    ["مدة الانتظار بالدقائق", "Layover duration in minutes"],
    ["رمز مطار التوقف", "Stopover airport code"],
    ["رابط شعار شركة الطيران (اختياري HTTPS)", "Airline logo URL (optional HTTPS)"],
    ["الزيادة على السعر الأساسي", "Supplement to base fare"],
    ["وزن حقيبة المقصورة (كجم)", "Cabin baggage (kg)"],
    ["وزن أمتعة السفر (كجم)", "Checked baggage (kg)"],
    ["تغيير التاريخ", "Date change"],
    ["اختيار المقعد", "Seat selection"],
    ["رمز المطار IATA", "IATA airport code"],
    ["اسم المطار", "Airport name"],
    ["المنطقة الزمنية", "Time zone"],
    ["إعداد رحلة في يوم محدد", "Flight settings for a specific date"],
    [
      ("اترك السعر أو السعة فارغًا لاستخدام قيمة الرحلة الأساسية. إغلاق اليوم "
        + "يمنع الحجوزات الجديدة ويحافظ على الطلبات الحالية."),
      ("Leave price or capacity blank to use the flight default. Closing a "
        + "date prevents new bookings and preserves existing bookings.")
    ],
    ["السعر الأساسي للبالغ", "Base adult fare"],
    ["سعة اليوم", "Date capacity"],
    ["إغلاق الحجز في هذا اليوم", "Close bookings for this date"],
    ["استعادة إعدادات الرحلة الأساسية", "Restore flight defaults"],
    ["إعدادات الأيام", "Date settings"],
    ["أساسي", "Default"],
    ["أساسية", "Default"],
    ["متاح", "Available"],
    ["مغلق", "Closed"],
    ["إضافة أو تحديث شركة طيران", "Add or update an airline"],
    ["رمز الشركة", "Airline code"],
    ["لون الشعار", "Logo color"],
    ["رابط الشعار HTTPS", "HTTPS logo URL"],
    [
      "لتعديل شركة، أدخل نفس الرمز. تظهر الشركات في إضافة الرحلات والبحث.",
      ("To update an airline, enter the same code. Airlines appear in the "
        + "offer editor and search results.")
    ],
    ["محتوى أول شريحة في الرئيسية", "First home slide content"],
    ["اترك الحقل فارغًا للعودة للنص الأصلي.", "Leave a field blank to restore its default text."],
    ["حفظ المحتوى", "Save content"],
    ["عبارة أعلى الرئيسية بالعربية", "Arabic home tagline"],
    ["عنوان الرئيسية بالعربية", "Arabic home title"],
    ["تكملة العنوان بالعربية", "Arabic title accent"],
    ["وصف الرئيسية بالعربية", "Arabic home description"],
    ["عبارة أعلى الرئيسية بالإنجليزية", "English home tagline"],
    ["العنوان بالإنجليزية", "English title"],
    ["تكملة العنوان بالإنجليزية", "English title accent"],
    ["الوصف بالإنجليزية", "English description"],
    ["السؤال بالعربية", "Question in Arabic"],
    ["السؤال بالإنجليزية", "Question in English"],
    ["الإجابة بالعربية", "Answer in Arabic"],
    ["الإجابة بالإنجليزية", "Answer in English"],
    ["إضافة سؤال", "Add question"],
    ["حفظ التعديل", "Save changes"],
    ["تحريك لأعلى", "Move up"],
    ["حذف", "Delete"],
    ["إضافة شريحة", "Add slide"],
    ["عنوان الشريحة", "Slide title"],
    ["تكملة العنوان", "Title accent"],
    ["العبارة العلوية", "Tagline"],
    ["رابط الصورة HTTPS", "HTTPS image URL"],
    ["رابط زر الشريحة داخل الموقع", "Internal slide button URL"],
    ["شرائح الكاروسل", "Carousel slides"],
    ["إقامتك مع وجهة", "Your stay with Wijha"],
    ["المدينة أو الوجهة", "City or destination"],
    ["اكتب اسم مدينة في العالم", "Enter a city anywhere in the world"],
    ["الغرف", "Rooms"],
    ["البالغون", "Adults"],
    ["الأطفال", "Children"],
    ["نوع الإقامة", "Stay type"],
    ["فردي / عزاب", "Individual / solo"],
    ["أسرة", "Family"],
    ["إقامة عائلية", "Family stay"],
    ["إقامة فردية / عزاب", "Individual / solo stay"],
    ["ابحث عن إقامة", "Search stays"],
    ["تصنيف النجوم", "Star rating"],
    ["كل التصنيفات", "All ratings"],
    ["نجوم", "stars"],
    ["إقامة متاحة وفق المخزون المسجل بالموقع", "stays available in the website inventory"],
    [
      ("لا توجد فنادق مسجلة ومتاحة لهذه المدينة والتواريخ والضيوف. جرّب مدينة "
        + "أخرى أو غيّر التواريخ."),
      ("No registered hotels are available for this city, dates and guests. "
        + "Try another city or change your dates.")
    ],
    ["بيانات المدن:", "City data:"],
    [
      "قائمة المدن لا تعني وجود فنادق مسجلة في كل مدينة.",
      "The city list does not mean hotels are listed in every city."
    ],
    ["عودة للفنادق", "Back to hotels"],
    ["معلومات وسياسة الإقامة", "Stay information and policies"],
    ["الموقع الرسمي للفندق", "Official hotel website"],
    [
      "هذا عرض تجريبي، وصوره الحالية توضيحية. لا يمثل حجزًا لدى فندق فعلي.",
      ("This is a sample listing with illustrative images. It does not "
        + "represent a reservation at an actual hotel.")
    ],
    ["اختر نوع الغرفة", "Choose a room type"],
    ["احجز هذه الغرفة", "Book this room"],
    ["لا توجد غرف متاحة تناسب اختياراتك.", "No available rooms match your selection."],
    ["عرض تجريبي", "Sample listing"],
    ["عرض الغرف", "View rooms"],
    ["من / غرفة / ليلة", "From / room / night"],
    ["الإفطار مشمول", "Breakfast included"],
    ["الإفطار غير مشمول", "Breakfast not included"],
    ["بدون إفطار", "Without breakfast"],
    ["قابل للإلغاء حسب السياسة", "Cancellable under the policy"],
    ["قابل للإلغاء وفق السياسة", "Cancellable under the policy"],
    ["قابل للإلغاء وفق سياسة الفندق", "Cancellable under the hotel policy"],
    ["غير قابل للاسترداد", "Non-refundable"],
    ["بيانات حجز الإقامة", "Stay booking details"],
    ["تفاصيل الإقامة", "Stay details"],
    ["أسماء الضيوف", "Guest names"],
    [
      "قرأت سياسة الإقامة والغرفة وأوافق عليها",
      "I have read and agree to the stay and room policies"
    ],
    ["متابعة للدفع التجريبي", "Continue to demo payment"],
    ["إجمالي الإقامة:", "Stay total:"],
    ["الأعمار وقت الوصول:", "Ages at check-in:"],
    ["غرفة قياسية", "Standard room"],
    ["غرفة", "room"],
    ["ليلة", "night"],
    ["بالغ", "adult"],
    ["طفل", "child"],
    ["حتى", "Up to"],
    ["طفل لكل غرفة", "children per room"],
    ["بالغ و", "adults and"],
    ["كل غرفة", "per room"],
    ["اسم الفندق", "Hotel name"],
    ["أقصى إجمالي للإقامة", "Maximum stay total"],
    ["ترتيب السعر", "Price order"],
    ["الأقل سعرًا", "Lowest price"],
    ["الأعلى سعرًا", "Highest price"],
    ["إدارة الفنادق والغرف", "Manage hotels and rooms"],
    ["معلومات الفندق وصوره", "Hotel information and photos"],
    ["الدولة", "Country"],
    ["عدد النجوم 0–5", "Stars 0–5"],
    ["الموقع الرسمي HTTPS", "Official website HTTPS"],
    [
      "المرافق مفصولة بفاصلة: واي فاي,مسبح,مواقف",
      "Comma-separated amenities: Wi-Fi, pool, parking"
    ],
    ["معرض صور الفندق: رابط HTTPS في كل سطر", "Hotel gallery: one HTTPS URL per line"],
    [
      "سياسة الإقامة والإلغاء ومتطلبات تسجيل الوصول",
      "Stay and cancellation policies and check-in requirements"
    ],
    ["بيانات وصور تجريبية", "Sample data and photos"],
    ["حفظ الفندق", "Save hotel"],
    ["إضافة نوع غرفة", "Add room type"],
    ["تعديل الغرفة", "Edit room"],
    ["اسم الغرفة", "Room name"],
    ["سعر الغرفة لليلة", "Room price per night"],
    ["عدد الغرف المتاحة", "Room inventory"],
    ["أقصى بالغين لكل غرفة", "Maximum adults per room"],
    ["أقصى أطفال لكل غرفة", "Maximum children per room"],
    ["الغرفة منشورة", "Room published"],
    ["حفظ الغرفة", "Save room"],
    ["سعر ومخزون يوم محدد", "Price and inventory for a specific night"],
    ["نوع الغرفة", "Room type"],
    ["تاريخ الليلة", "Stay night"],
    ["سعر الليلة (فارغ ", " أساسي)=Nightly rate (blank = default)"],
    ["المخزون (فارغ ", " أساسي)=Inventory (blank = default)"],
    ["إغلاق الحجز لهذه الليلة", "Close bookings for this night"],
    ["حفظ اليوم", "Save date settings"],
    ["استعادة الأساسي", "Restore defaults"],
    ["مخزون", "Inventory"],
    [
      ("أضف الفندق واسمه ومدينته وصورته الرئيسية من تبويب العروض، ثم أكمل "
        + "بياناته وغرفه هنا. الصورة الرئيسية ومعرض الصور يجب أن يكونا للفندق "
        + "نفسه عند إدخال بيانات فعلية."),
      ("Add the hotel's name, city and main image in Offers, then complete "
        + "its information and rooms here. Use the hotel's own images when "
        + "entering actual hotel data.")
    ],
    ["عمر الطفل", "Child age"],
    ["وقت الوصول", "at check-in"],
    ["اختر العمر", "Select age"],
    ["أقل من سنة", "Under one year"],
    ["سنة", "years"],
    [
      "لا توجد مدينة مطابقة؛ يمكنك كتابة المدينة يدويًا.",
      "No matching city. You can enter the city manually."
    ],
    ["المغادرة يجب أن تكون بعد الوصول.", "Check-out must be after check-in."],
    ["حدد بالغًا واحدًا على الأقل لكل غرفة.", "Select at least one adult per room."],
    ["خطط براحة", "Plan comfortably"],
    ["رحلتك القادمة", "Your next journey"],
    ["أفكار سفر مميزة", "Featured travel ideas"],
    ["إيقاف العرض التلقائي", "Pause autoplay"],
    ["تشغيل العرض التلقائي", "Resume autoplay"],
    ["استكشف الآن", "Explore now"],
    ["ابتداءً من / بالغ", "From / adult"],
    ["أعد البحث عن هذا المسار", "Search this route again"],
    ["مباشر", "Nonstop"],
    ["مباشرة", "Nonstop"],
    ["توقف", "stop"],
    ["محطات التوقف", "Stops"],
    ["توقف واحد أو أقل", "One stop or fewer"],
    ["كل الرحلات", "All flights"],
    ["الأرخص", "Cheapest"],
    ["الأقصر", "Shortest"],
    ["أفضل قيمة", "Best value"],
    ["أقصر مدة سفر", "Shortest journey"],
    ["السعر ومدة الرحلة", "Price and duration"],
    ["فلاتر الرحلات", "Flight filters"],
    ["الفلاتر", "Filters"],
    ["عرض الأوقات بتنسيق 24 ساعة", "Show times in 24-hour format"],
    ["عرض تقويم الأسعار", "Show fare calendar"],
    ["إخفاء تقويم الأسعار", "Hide fare calendar"],
    ["تحقق من الأسعار", "Check prices"],
    ["إخفاء الأسعار", "Hide fares"],
    ["تمت إعادة ضبط الفلاتر", "Filters have been reset"],
    ["رحلة مطابقة لمسار البحث.", "flights matching your route."],
    ["عرض", "Show"],
    ["خطوط الطيران", "Airlines"],
    ["المطارات", "Airports"],
    ["الوقت", "Time"],
    ["المسافرون ودرجة السفر", "Travelers and cabin"],
    ["تاريخ العودة", "Return date"],
    ["تبديل المدينتين", "Swap cities"],
    ["إضافة العودة", "Add return"],
    ["إضافة رحلة", "Add flight"],
    ["إغلاق", "Close"],
    ["فتح القائمة", "Open menu"],
    ["تفعيل الوضع الداكن", "Enable dark mode"],
    ["الوضع الداكن", "Dark mode"],
    ["تبديل المظهر", "Toggle theme"],
    ["معلومات الرحلة", "Flight details"],
    ["عرض معلومات الرحلة", "View flight details"],
    ["الفئات السابقة", "Previous fares"],
    ["الفئات التالية", "Next fares"],
    ["توقف في", "Stopover in"],
    ["مع توقف", "With a stop"],
    ["غير مشمولة", "Not included"],
    ["شاملة أمتعة السفر", "Checked baggage included"],
    ["السعر للمسافر · شامل الرسوم التجريبية", "Price per traveler · demo fees included"],
    ["أسعار ومواعيد وسياسات تجريبية · إجمالي", "Demo prices, schedules and policies · total"],
    ["أقل سعر خلال الفترة", "Lowest fare in this period"],
    [
      "أسعار تجريبية للمسافر. اختر يومًا لتحديث نتائج الرحلات.",
      "Demo prices per traveler. Select a date to update the flight results."
    ],
    ["من إجمالي", "of"],
    ["من أصل", "out of"],
    ["مقعد بهذا السعر", "seats at this price"],
    ["اعرض المقاعد المتاحة", "Check available seats"],
    ["حدّد تاريخ السفر لمعرفة العدد المتبقي", "Select a travel date to check remaining seats"],
    ["لا توجد مقاعد متاحة", "No seats available"],
    ["مطار", "Airport"],
    ["أمتعة السفر", "Checked baggage"],
    ["أمتعة المقصورة", "Cabin baggage"],
    ["مسافرين", "travelers"],
    ["مسافر", "traveler"],
    ["من سنتين إلى 11 سنة", "Ages 2–11"],
    ["أقل من سنتين", "Under 2 years"],
    ["12 سنة فأكثر", "Ages 12 and over"],
    ["الرضّع", "Infants"],
    ["رضيع (أقل من سنتين)", "Infant (under 2)"],
    ["طفل (2–11 سنة)", "Child (ages 2–11)"],
    ["بالغ (12 سنة فأكثر)", "Adult (12 and over)"],
    ["السياحية المميزة", "Premium economy"],
    ["السياحية", "Economy"],
    ["الدرجة السياحية", "Economy class"],
    ["الأعمال", "Business"],
    ["الأولى", "First"],
    ["جاري تحميل المطارات…", "Loading airports…"],
    [
      "لا توجد مطارات مطابقة، جرّب اسم المدينة أو رمز المطار.",
      "No matching airports. Try a city name or airport code."
    ],
    [
      "تعذر تحميل المطارات. يمكنك كتابة المدينة أو رمز المطار.",
      "Airports could not be loaded. Enter a city or airport code manually."
    ],
    ["مطار المغادرة للرحلة الإضافية", "Departure airport for the additional flight"],
    ["مطار الوصول للرحلة الإضافية", "Arrival airport for the additional flight"],
    ["حذف الرحلة", "Remove flight"],
    ["تجاوز إلى المحتوى", "Skip to content"],
    [
      "دليل البحث واختيار التذكرة وإدارة الحجز في وجهة.",
      "A guide to searching, choosing fares and managing bookings with Wijha."
    ],
    ["ابحث بالطريقة المناسبة", "Choose how you travel"],
    ["قارن قبل الاختيار", "Compare before choosing"],
    ["اعرف أمتعتك", "Know your baggage"],
    ["راجع التوقفات", "Check connections"],
    ["جهّز بيانات المسافرين", "Prepare traveler details"],
    ["تابع طلبك", "Track your booking"],
    [
      ("اختر ذهابًا فقط أو ذهابًا وعودة أو وجهات متعددة. ابحث عن المدينة أو "
        + "رمز المطار، وحدد التاريخ والمسافرين ودرجة السفر."),
      ("Choose one-way, return or multi-city travel. Search by city or "
        + "airport code, then select dates, travelers and cabin class.")
    ],
    [
      ("استخدم فلاتر التوقفات وشركة الطيران والأوقات والأمتعة، وقارن الأيام "
        + "في التقويم. السعر النهائي يعتمد على اليوم والفئة والمسافرين."),
      ("Filter by stops, airline, times and baggage, and compare dates in the "
        + "calendar. The final price depends on the date, fare and travelers.")
    ],
    [
      ("حقيبة المقصورة معك داخل الطائرة، والأمتعة المسجّلة تُسلّم عند المطار. "
        + "الوزن موضح لكل فئة ولكل رحلة؛ صفر كجم يعني أن أمتعة هذا النوع غير "
        + "مشمولة."),
      ("Cabin baggage travels with you on board; checked baggage is handed "
        + "over at the airport. Allowances are shown for each fare and flight. "
        + "Zero kg means that baggage type is not included.")
    ],
    [
      ("الرحلة المباشرة لا تحتوي على توقف. راجع مطار الانتظار ومدته في "
        + "الرحلات المتصلة، وتحقق من متطلبات العبور لدى الجهات الرسمية قبل السفر "
        + "الفعلي."),
      ("A nonstop flight has no stops. Check the connection airport and "
        + "layover duration, and consult official transit requirements before "
        + "actual travel.")
    ],
    [
      ("اكتب الاسم كما في الجواز، وراجع الجنسية وتاريخ الميلاد وانتهاء "
        + "الجواز. فحص الصيغة داخل الموقع لا يؤكد صلاحية الجواز أو متطلبات الدخول."),
      ("Enter the name as shown in the passport and check nationality, birth "
        + "date and passport expiry. Website format checks do not confirm "
        + "passport validity or entry requirements.")
    ],
    [
      ("تجد ملخص المسافرين والأمتعة والتوقفات في طلباتي. يمكنك إلغاء الطلب "
        + "الذي لم يكتمل دفعه، أو حفظ مستند الطلب المكتمل من زر طباعة / حفظ PDF."),
      ("Find traveler, baggage and connection summaries in My bookings. You "
        + "can cancel unpaid bookings or save a completed booking document using "
        + "Print / Save PDF.")
    ],
    ["قائمة شخصية للمراجعة على هذه الصفحة.", "A personal checklist for this page."],
    ["مراجعة الاسم وتواريخ الجواز", "Check names and passport dates"],
    [
      "التحقق من متطلبات الدخول والعبور لدى الجهات الرسمية",
      "Check official entry and transit requirements"
    ],
    ["مراجعة وزن الأمتعة لكل رحلة", "Check baggage allowance for every flight"],
    [
      "مراجعة مطارات المغادرة والوصول وأوقات التوقف",
      "Check departure and arrival airports and layover times"
    ],
    ["حفظ مرجع الطلب والمستند", "Save the booking reference and document"],
    [
      ("وجهة في هذه النسخة نموذج تجريبي للحجز، ولا يصدر تذاكر فعلية أو ينفذ "
        + "دفعًا حقيقيًا. شروط الدخول والأمتعة النهائية تعتمد على الجهات الرسمية "
        + "وشركة الطيران."),
      ("This version of Wijha is a booking demo. It does not issue actual "
        + "tickets or process real payments. Official authorities and airlines "
        + "determine final entry and baggage requirements.")
    ],
    ["أمان حسابك", "Account security"],
    ["كلمة مرور جديدة", "New password"],
    ["أدخل رمز التحقق", "Enter verification code"],
    [
      "أدخل البريد المرتبط بحسابك وسنرسل لك رمزًا صالحًا لمدة ١٠ دقائق.",
      "Enter your account email and we will send a code valid for 10 minutes."
    ],
    [
      "اكتب الرمز المكوّن من ٦ أرقام الذي وصلك عبر البريد.",
      "Enter the 6-digit code sent to your email."
    ],
    ["أنشئ كلمة مرور قوية ولا تشاركها مع أحد.", "Create a strong password and do not share it."],
    ["العودة لتسجيل الدخول", "Back to sign in"],
    ["استعادة كلمة المرور", "Reset password"],
    ["الرمز", "Code"],
    ["اختر الخيار الذي يناسبك!", "Choose the option that suits you."],
    [
      "ابحث بمرجع الطلب أو الوجهة، وتابع حالة حجوزاتك.",
      ("Search by booking reference or destination and track your booking "
        + "status.")
    ],
    ["تم", "Done"],
    ["إغلاق الرسالة", "Dismiss notification"],
    ["رحلتك تبدأ من وجهة", "Your journey starts with Wijha"],
    ["اختر مسارك، ودع الباقي علينا", "Choose your route and leave the rest to us"],
    ["ذهاب فقط", "One way"],
    ["ذهاب وعودة", "Round trip"],
    ["وجهات متعددة", "Multi-city"],
    ["درجة السفر", "Cabin class"],
    ["رحلات مباشرة فقط", "Direct flights only"],
    ["ابحث ⌕", "Search ⌕"],
    ["حتى 6 مسافرين، ورضيع واحد لكل بالغ.", "Up to 6 travelers and one infant per adult."],
    ["مسافر واحد", "1 traveler"],
    [
      "راجع الأمتعة وشروط التذكرة، وجهّز بيانات المسافرين، وتابع طلبك من حسابك.",
      ("Check baggage and fare conditions, prepare traveler details and track "
        + "your booking from your account.")
    ],
    ["هل الأسعار حقيقية؟", "Are these prices live?"],
    ["هل يصدر الموقع تذاكر سفر فعلية؟", "Does the site issue flight tickets?"],
    ["كيف أبحث عن فندق؟", "How do I search for a hotel?"],
    ["كيف أعرف المقاعد المتبقية؟", "How can I check remaining seats?"],
    ["أين أجد طلباتي؟", "Where can I find my bookings?"],
    ["هل الدفع حقيقي؟", "Are payments real?"],
    ["رحلتك القادمة أقرب مما تتخيل.", "Your next journey is closer than you think."],
    ["مكان مميز لكل رحلة.", "A special place for every journey."],
    ["إقامة للعائلة على طريقتكم.", "Family stays your way."],
    ["رحلة واحدة وحكايات كثيرة.", "One journey, countless stories."],
    ["اعرف أمتعتك قبل الحجز.", "Know your baggage before booking."],
    ["إدارة الطلبات", "Manage bookings"],
    ["اختر نوع التذكرة", "Select a fare"],
    ["اختيار", "Select"],
    ["اختيار مقعد قياسي", "Standard seat selection"],
    ["استرداد جزئي وفق شروط الفئة", "Partial refund subject to fare conditions"],
    ["الأسئلة الشائعة", "Frequently asked questions"],
    ["الأمتعة", "Baggage"],
    ["الإلغاء", "Cancellation"],
    ["التعديل برسوم وفارق السعر", "Changes subject to fees and fare difference"],
    ["الحالة", "Status"],
    ["الرحلة", "Flight"],
    ["بعد 6 م", "After 6 PM"],
    ["تحديث إعدادات التسعير والأمتعة", "Update pricing and baggage settings"],
    ["تحديث إعدادات اليوم", "Update date settings"],
    ["تحديث محتوى الرئيسية", "Update homepage content"],
    [
      "تعديل واحد دون رسوم خدمة، مع فارق السعر",
      "One change without service fees; fare difference applies"
    ],
    ["جميع الرحلات", "All flights"],
    ["حفظ حساب موظف", "Save staff account"],
    ["دون رسوم خدمة، مع فارق السعر", "No service fees; fare difference applies"],
    ["رصيد جزئي وفق شروط الفئة", "Partial credit subject to fare conditions"],
    ["شروط توضيحية لفئة تجريبية", "Illustrative demo fare conditions"],
    ["طائرة تجريبية", "Demo aircraft"],
    ["فئة", "Fare"],
    ["قبل 6 ص", "Before 6 AM"],
    ["كل الحالات", "All statuses"],
    [
      "لا توجد رحلات مطابقة. جرّب تغيير خيارات البحث أو إعادة ضبط الفلاتر.",
      "No matching flights. Change your search options or reset the filters."
    ],
    ["مسافر واحد، السياحية", "1 traveler, Economy"],
    ["مكتمل", "Completed"],
    ["الرحلات", "flights"],
    ["السعر", "Price"],
    ["مقعد عشوائي", "Random seat assignment"],
    ["عرض السجل", "View history"],
    [
      "هذه بيانات رحلة تجريبية وليست جدول رحلات مباشرًا.",
      "This is demo flight data, not a live flight schedule."
    ],
    ["مطار آل مكتوم", "Al Maktoum Airport"],
    ["مطار الأمير محمد بن عبد العزيز", "Prince Mohammad bin Abdulaziz Airport"],
    ["مطار البحرين الدولي", "Bahrain International Airport"],
    ["مطار القاهرة الدولي", "Cairo International Airport"],
    ["مطار الكويت الدولي", "Kuwait International Airport"],
    ["مطار الملك خالد", "King Khalid Airport"],
    ["مطار الملك خالد الدولي", "King Khalid International Airport"],
    ["مطار الملك عبد العزيز الدولي", "King Abdulaziz International Airport"],
    ["مطار الملك فهد الدولي", "King Fahd International Airport"],
    ["مطار الملكة علياء الدولي", "Queen Alia International Airport"],
    ["مطار جون إف كينيدي", "John F. Kennedy Airport"],
    ["مطار حمد الدولي", "Hamad International Airport"],
    ["مطار حيدر علييف", "Heydar Aliyev Airport"],
    ["مطار دبي الدولي", "Dubai International Airport"],
    ["مطار رفيق الحريري", "Rafic Hariri Airport"],
    ["مطار زايد الدولي", "Zayed International Airport"],
    ["مطار سخيبول", "Schiphol Airport"],
    ["مطار سوفارنابومي", "Suvarnabhumi Airport"],
    ["مطار سوكارنو هاتا", "Soekarno-Hatta Airport"],
    ["مطار شارل ديغول", "Charles de Gaulle Airport"],
    ["مطار شانغي", "Changi Airport"],
    ["مطار كوالالمبور الدولي", "Kuala Lumpur International Airport"],
    ["مطار ليوناردو دا فينشي", "Leonardo da Vinci Airport"],
    ["مطار محمد الخامس", "Mohammed V Airport"],
    ["مطار مراكش المنارة", "Marrakech Menara Airport"],
    ["مطار مسقط الدولي", "Muscat International Airport"],
    ["مطار ناريتا", "Narita Airport"],
    ["مطار نغوراه راي", "Ngurah Rai Airport"],
    ["مطار نينوي أكينو", "Ninoy Aquino Airport"],
    ["مطار هيثرو", "Heathrow Airport"],
    ["6 ص - 12 ظ", "6 AM - 12 PM"],
    ["12 ظ - 6 م", "12 PM - 6 PM"],
    ["المخزون (فارغ = أساسي)", "Inventory (blank = default)"],
    ["سعر الليلة (فارغ = أساسي)", "Nightly rate (blank = default)"],
    ["(فارغة = بدون تغيير)", "Blank to keep unchanged"],
    ["خطأ", "Error"],
    ["راجع اختيار الرحلة", "Check your flight selection"],
    ["أحد العروض لم يعد متاحًا.", "One of the offers is no longer available."],
    [
      "أحد تواريخ الرحلة أصبح في الماضي. أعد البحث.",
      "A flight date is in the past. Search again."
    ],
    ["أحد عروض الرحلة لم يعد متاحًا.", "One of the selected flights is no longer available."],
    ["أدخل بريدًا إلكترونيًا صحيحًا.", "Enter a valid email address."],
    [
      "أرسلنا رمزًا جديدًا إلى بريدك. الرمز السابق لم يعد صالحًا.",
      "A new code has been sent. The previous code is no longer valid."
    ],
    ["أسعار الأمتعة غير مكتملة.", "Baggage prices are incomplete."],
    [
      "أضف الفندق أولًا من تبويب العروض ثم اختره هنا.",
      "Add a hotel in Offers first, then select it here."
    ],
    ["أفكار للسفر", "Travel ideas"],
    ["أقرب مما تتخيل.", "Closer than you think."],
    ["أكثر من وجهة", "More than one destination"],
    ["أكمل أسماء وسياسات الفئات.", "Complete all fare names and policies."],
    ["أكمل اختيار كل رحلات الحجز.", "Select all flights for this booking."],
    ["أكمل السؤال والإجابة باللغتين.", "Complete the question and answer in both languages."],
    [
      "أكمل المدن والتواريخ المتتابعة لكل وجهات الرحلة.",
      "Complete cities and consecutive dates for all journey legs."
    ],
    [
      "أكمل بيانات التواصل والضيوف والموافقة على السياسة.",
      "Complete contact and guest details and accept the policy."
    ],
    [
      "أكمل نصوص الشريحة، حتى 500 حرف لكل حقل.",
      "Complete slide text, up to 500 characters per field."
    ],
    ["إجراء تسعير غير صحيح.", "Invalid pricing action."],
    ["إجراء غير صحيح.", "Invalid action."],
    [
      ("إذا كان البريد مسجلًا فستصلك رسالة بالرمز. افحص صندوق الوارد والرسائل "
        + "غير المرغوبة."),
      ("If this email is registered, you will receive a code. Check your "
        + "inbox and spam folder.")
    ],
    ["إعداد ناقص", "Missing configuration"],
    ["إعدادات التسعير غير مكتملة.", "Pricing settings are incomplete."],
    ["إقامات مختارة", "Selected stays"],
    ["إقامة تناسب كل رحلة", "A stay for every journey"],
    ["إقامة تناسبك", "A stay that suits you"],
    ["إقامة للعائلة", "Family stays"],
    ["إلهام لرحلتك القادمة", "Inspiration for your next journey"],
    ["إلى أين تسافر قريبًا؟", "Where will you travel next?"],
    [
      "ابحث عن رحلة أو فندق وقارن النتائج من الصفحة نفسها.",
      "Search for flights or hotels and compare results on one page."
    ],
    ["اختر إقامتك القادمة", "Choose your next stay"],
    [
      "اختر الإقامة المناسبة لوجهتك ووقتك.",
      "Choose a stay that suits your destination and dates."
    ],
    [
      ("اختر تاريخ السفر في تفاصيل الرحلة لعرض العدد المتبقي ضمن السعة "
        + "التجريبية."),
      "Select a travel date in flight details to see remaining demo seats."
    ],
    ["اختر تاريخ سفر صحيحًا.", "Select a valid travel date."],
    [
      "اختر تاريخ وصول صحيحًا ومغادرة بعد الوصول.",
      "Select a valid arrival date and a later departure date."
    ],
    [
      "اختر تاريخًا متتابعًا مع باقي رحلات الحجز.",
      "Select a date consistent with the other flights."
    ],
    [
      "اختر تبويب الفنادق، ثم أدخل المدينة وتاريخ الوصول والمغادرة وعدد الضيوف.",
      ("Select Hotels and enter the city, arrival and departure dates and "
        + "guest count.")
    ],
    ["اختر جهة إصدار الجواز للمسافر", "Select the passport issuing country for traveler"],
    ["اختر مدينة صحيحة للفندق.", "Select a valid hotel city."],
    [
      "اختر وجهتك، ثم قارن التاريخ والأمتعة وفئة التذكرة قبل الحجز.",
      ("Choose your destination and compare dates, baggage and fares before "
        + "booking.")
    ],
    ["اختر يوم السفر المناسب", "Choose your travel day"],
    ["اختيار أمتعة غير صحيح.", "Invalid baggage selection."],
    [
      "استخدم روابط HTTPS صحيحة للصور والموقع الرسمي.",
      "Use valid HTTPS links for photos and the official website."
    ],
    ["استكشف الأسعار حسب اليوم", "Explore prices by date"],
    [
      ("استكشف رحلات وإقامات تجريبية في مدن عديدة. جميع الأسعار والحجوزات "
        + "توضيحية."),
      ("Explore demo flights and stays in many cities. All prices and "
        + "bookings are illustrative.")
    ],
    [
      "استكشف رحلات وفنادق تجريبية في مدن كثيرة.",
      "Explore demo flights and hotels in many cities."
    ],
    ["استكشف مدنًا جديدة بأسعار تجريبية واضحة.", "Explore new cities with clear demo prices."],
    ["استكشف وجهات أكثر", "Explore more destinations"],
    [
      "استكشف وجهات جديدة وخطط لرحلتك بكل سهولة.",
      "Discover new destinations and plan your journey easily."
    ],
    [
      ("استورد database/migrate_admin.sql في قاعدة بيانات وجهة الحالية أولًا. "
        + "لا تحذف قاعدة البيانات."),
      ("Import database/migrate_admin.sql into the existing Wijha database "
        + "first. Keep the existing database.")
    ],
    [
      ("استورد database/migrate_pricing_baggage.sql في قاعدة وجهة الحالية "
        + "لتفعيل إعدادات التسعير والأمتعة. لا تحذف قاعدة البيانات."),
      ("Import database/migrate_pricing_baggage.sql into the existing Wijha "
        + "database to enable pricing and baggage settings. Keep the existing "
        + "database.")
    ],
    [
      "استورد database/migrate_pricing_baggage.sql لتفعيل تسعير الرحلات.",
      "Import database/migrate_pricing_baggage.sql to enable flight pricing."
    ],
    ["استورد migrate_hotels.sql أولًا.", "Import migrate_hotels.sql first."],
    ["اضبط ADMIN_PASSWORD_HASH أولاً في ملف .env", "Set ADMIN_PASSWORD_HASH in .env first."],
    ["اعرف السعر قبل المتابعة", "See the price before continuing"],
    [
      "اكتب من ٥ إلى ٢٠ حرفًا إنجليزيًا أو رقمًا كما على صفحة الجواز، دون رموز.",
      ("Enter 5 to 20 English letters or digits exactly as shown on your "
        + "passport, without symbols.")
    ],
    ["اكتشف مع وجهة", "Discover with Wijha"],
    ["اكتشف وجهات أكثر مع وجهة", "Discover more destinations with Wijha"],
    ["الأحد", "Sunday"],
    ["الأربعاء", "Wednesday"],
    ["الإثنين", "Monday"],
    ["الثلاثاء", "Tuesday"],
    ["الجمعة", "Friday"],
    ["الخميس", "Thursday"],
    ["السبت", "Saturday"],
    [
      "الأمتعة الإضافية متاحة للبالغين والأطفال فقط.",
      "Extra baggage is available for adults and children only."
    ],
    ["الإجمالي يتجاوز الحد المسموح للحجز.", "The total exceeds the booking limit."],
    ["البريد مستخدم في حساب آخر.", "This email is used by another account."],
    [
      ("الجواز الأمريكي من التصميم الحديث: حرف إنجليزي يتبعه ٨ أرقام. إذا كان "
        + "جوازك بتصميم أقدم، اختر جهة إصدار أخرى للمراجعة اليدوية."),
      ("A modern US passport number has one English letter followed by 8 "
        + "digits. For an older passport format, select another issuing country "
        + "for manual review.")
    ],
    [
      ("الجواز الصيني العادي: رقم من ٩ خانات يبدأ بحرف إصدار ويتبعه أرقام حسب "
        + "السلسلة."),
      ("A regular Chinese passport number has 9 characters, beginning with an "
        + "issuance letter followed by digits according to its series.")
    ],
    ["الحد الأقصى 12 شريحة لكل لغة.", "Maximum 12 slides per language."],
    ["الحد الأقصى 30 سؤالًا.", "Maximum 30 questions."],
    ["الحد الأقصى للإقامة 90 ليلة.", "Maximum stay is 90 nights."],
    ["الرحلة غير موجودة.", "Flight not found."],
    ["الرمز غير صحيح. حاول مجددًا.", "Incorrect code. Try again."],
    ["السؤال غير موجود.", "Question not found."],
    [
      "السعة أقل من المقاعد المحجوزة في هذا اليوم.",
      "Capacity is below the seats already booked for this date."
    ],
    [
      "السعة الأساسية لا تكفي للحجوزات الحالية.",
      "Base capacity is insufficient for existing bookings."
    ],
    [
      "السعة الجديدة لا تناسب ضيوف أحد الحجوزات الحالية.",
      "The new capacity cannot accommodate guests in an existing booking."
    ],
    ["الشريحة غير موجودة.", "Slide not found."],
    ["العربية والإنجليزية", "Arabic and English"],
    ["العمر لا يطابق فئة المسافر", "Age does not match the traveler category"],
    ["العودة للبحث", "Back to search"],
    [
      "الغرف المتبقية لا تكفي لكل ليالي الإقامة.",
      "Not enough rooms are available for every night of the stay."
    ],
    [
      "الغرف المطلوبة لم تعد متاحة لهذه الإقامة.",
      "The requested rooms are no longer available for this stay."
    ],
    ["الغرفة غير صحيحة.", "Invalid room."],
    ["الغرفة غير موجودة.", "Room not found."],
    [
      "الغرفة لا تناسب عدد البالغين أو الأطفال المحدد.",
      "This room cannot accommodate the selected adults and children."
    ],
    ["الغرفة لم تعد متاحة.", "This room is no longer available."],
    ["الفندق لم يعد متاحًا.", "This hotel is no longer available."],
    ["المخزون الجديد أقل من الحجوزات القائمة.", "The new inventory is below existing bookings."],
    ["النص أطول من الحد المسموح.", "The text exceeds the allowed length."],
    [
      "انتظر حتى ينتهي العداد قبل إعادة الإرسال.",
      "Wait for the countdown to finish before resending."
    ],
    ["انتهت جلسة البحث. ابدأ بحثًا جديدًا.", "Your search session expired. Start a new search."],
    [
      "انتهت صفحة الحجز أو تم إرسالها من قبل. أعد فتح بيانات الحجز.",
      ("This booking page expired or was already submitted. Reopen the "
        + "booking details.")
    ],
    [
      "انتهت صلاحية الرمز أو المحاولات. أعد الإرسال من هنا.",
      "The code or attempt limit expired. Request a new code here."
    ],
    ["بحث سهل", "Easy search"],
    ["تأكيد الهوية", "Verify identity"],
    [
      "تابع تفاصيل الطلب واحفظ مستنده التجريبي.",
      "Track booking details and save your demo document."
    ],
    [
      "تجاهل هذه الرسالة وسيظل حسابك كما هو. لا تشارك رمز التحقق مع أي شخص.",
      ("Ignore this message to keep your account unchanged. Never share your "
        + "verification code.")
    ],
    ["تحديث الفنادق", "Update hotels"],
    ["تحقق من الرمز أولًا.", "Verify the code first."],
    ["تحقق من الرمز مرة أخرى.", "Verify the code again."],
    ["ترتيب الرحلات", "Sort flights"],
    ["تصفح العروض", "Browse offers"],
    ["تصفية الرحلات المقترحة", "Filter suggested flights"],
    [
      "تعذر إرسال البريد الآن. راجع إعدادات SMTP وحاول لاحقًا.",
      "Unable to send email now. Check SMTP settings and try later."
    ],
    [
      "تعذر تحديث كلمة المرور. حاول طلب رمز جديد.",
      "Unable to update the password. Request a new code."
    ],
    ["تعذر حفظ الطلب", "Unable to save booking"],
    ["تفاصيل منظمة", "Organized details"],
    ["تفاصيل واضحة قبل السفر", "Clear details before travel"],
    ["تقويم أسعار واضح", "Clear price calendar"],
    ["تم تغيير كلمة المرور. سجّل دخولك الآن.", "Password changed. Sign in now."],
    [
      "تم حفظ إعدادات التسعير. الحجوزات السابقة لم تتغير.",
      "Pricing settings saved. Previous bookings remain unchanged."
    ],
    ["تم حفظ إعدادات الفندق.", "Hotel settings saved."],
    ["تم حفظ التعديلات.", "Changes saved."],
    [
      "تنقل بين الأيام في تقويم رحلات الطيران بضغطة واحدة.",
      "Browse flight calendar dates with one click."
    ],
    ["تنقل بين اللغتين في صفحات الموقع.", "Switch between languages across the site."],
    ["توجد رحلات متداخلة في مواعيد الحجز.", "Flight times overlap in this booking."],
    ["حالة غير صحيحة.", "Invalid status."],
    ["حجز الإقامة", "Book your stay"],
    ["حجوزاتك في حسابك", "Your bookings in your account"],
    [
      "حدد الغرف والبالغين والأطفال واختر الإقامة المناسبة لكم.",
      "Select rooms, adults and children and choose your stay."
    ],
    ["حدد تاريخ الإقامة.", "Select stay dates."],
    ["حدد عمر كل طفل وقت تسجيل الوصول.", "Select each child's age at check-in."],
    [
      "خدمة الاستعادة غير مهيأة. راجع إعدادات الموقع.",
      "Password recovery is not configured. Check site settings."
    ],
    ["خطط لرحلتك", "Plan your journey"],
    [
      "خطط لمسار يضم أكثر من مدينة وقارن اختياراتك.",
      "Plan a multi-city route and compare your options."
    ],
    ["خطط ليومك المناسب", "Plan your ideal day"],
    ["خطوات حجز واضحة", "Clear booking steps"],
    ["خيارات فنادق في مدن قريبة وبعيدة.", "Hotel options in destinations near and far."],
    [
      "رابط الصورة HTTPS، ورابط الزر مسار داخل الموقع مثل /search?kind=hotel",
      "Use an HTTPS image URL and an internal button link starting with /?."
    ],
    ["راجع أسعار الأمتعة والأوزان والحدود.", "Check baggage prices, weights and limits."],
    ["راجع أسماء جميع الضيوف.", "Check all guest names."],
    ["راجع أوقات تسجيل الوصول والمغادرة.", "Check arrival and departure times."],
    ["راجع إعدادات تاريخ الغرفة.", "Check the room date settings."],
    ["راجع اسم الغرفة والسعر والسعة والمخزون.", "Check room name, price, capacity and inventory."],
    ["راجع البحث", "Check your search"],
    [
      "راجع البيانات. كلمة المرور من 12 إلى 72 حرفًا.",
      "Check the details. The password must contain 12 to 72 characters."
    ],
    ["راجع التاريخ والسعر والسعة.", "Check the date, price and capacity."],
    [
      "راجع العرض والمقاعد المتاحة تجريبيًا قبل المتابعة.",
      "Review the offer and available demo seats before continuing."
    ],
    [
      "راجع الغرف والضيوف: بالغ واحد على الأقل لكل غرفة، وحتى 18 ضيفًا.",
      "Check rooms and guests: at least one adult per room and up to 18 guests."
    ],
    ["راجع بيانات الفندق.", "Check hotel details."],
    [
      "راجع بيانات المسافرين والطلب قبل تأكيد الحجز التجريبي.",
      "Review traveler and booking details before confirming your demo booking."
    ],
    ["راجع بيانات شركة الطيران.", "Check airline details."],
    ["راجع زيادات الفئات والأوزان.", "Check fare supplements and baggage weights."],
    ["راجع شركة الطيران والتوقيت والمدة.", "Check the airline, times and duration."],
    [
      "راجع معاملات التسعير: من صفر إلى 10، ومعاملات درجات السفر أكبر من صفر.",
      ("Check pricing factors: between zero and 10, with cabin factors "
        + "greater than zero.")
    ],
    ["رحلات أكثر، وجهات أبعد", "More journeys, further destinations"],
    ["رحلة غير صحيحة.", "Invalid flight."],
    ["رحلة مباشرة", "Direct flight"],
    ["رحلة واحدة", "One journey"],
    ["رقم الجواز غير مكتمل.", "Passport number is incomplete."],
    ["رمز CVV التجريبي", "Demo CVV code"],
    ["رمز استعادة كلمة المرور | وجهة", "Password reset code | Wijha"],
    [
      "رمز التحقق الخاص بك في وجهة صالح لمدة ١٠ دقائق.",
      "Your Wijha verification code is valid for 10 minutes."
    ],
    ["سافر بخطوات أسهل", "Travel in simpler steps"],
    [
      "سجّل دخولك ثم افتح صفحة طلباتي لمراجعة تفاصيل حجوزاتك التجريبية.",
      "Sign in and open My bookings to review your demo booking details."
    ],
    ["شوف الرحلة", "View flight"],
    [
      "صفِّ نتائج الطيران والفنادق حسب وجهتك وتاريخك.",
      "Filter flights and hotels by destination and date."
    ],
    ["طريقة دفع غير صحيحة", "Invalid payment method"],
    ["عدد المسافرين لا يطابق البحث.", "The traveler count does not match the search."],
    ["على طريقتكم.", "Your way."],
    ["عمان", "Amman"],
    ["عمر الطفل من صفر إلى 17 سنة.", "Child age must be between zero and 17 years."],
    ["غير متاح", "Unavailable"],
    ["فئة التذكرة:", "Fare:"],
    [
      "قارن أقل سعر تجريبي لكل يوم قبل اختيار رحلتك.",
      "Compare the lowest demo price for each date before choosing a flight."
    ],
    [
      "قارن الأسعار اليومية من تقويم رحلات الطيران.",
      "Compare daily prices in the flight calendar."
    ],
    ["قارن الأمتعة وفئات التذاكر", "Compare baggage and fares"],
    [
      "قارن الأوزان المشمولة وأضف حقائبك حسب احتياجك.",
      "Compare included allowances and add baggage as needed."
    ],
    ["قبل الحجز.", "Before booking."],
    ["كل خياراتك في مكان واحد", "All your options in one place"],
    ["كل ما تحتاجه لتخطط رحلتك", "Everything you need to plan your journey"],
    [
      ("كلمة المرور يجب أن تضم ١٢ حرفًا على الأقل وحرفًا ورقمًا، مع تطابق "
        + "التأكيد."),
      ("The password must contain at least 12 characters, a letter and a "
        + "digit, and match the confirmation.")
    ],
    ["كمية الأمتعة تتجاوز الحد المتاح للرحلة", "Baggage quantity exceeds the flight limit"],
    [
      "لا يمكن إعادة تفعيل الطلب: رحلة غير متاحة أو المقاعد لا تكفي.",
      ("Cannot reactivate this booking: a flight is unavailable or has "
        + "insufficient seats.")
    ],
    [
      "لا يمكن إعادة تفعيل حجز الفندق: الغرف غير متاحة.",
      "Cannot reactivate this hotel booking: rooms are unavailable."
    ],
    [
      "لا يمكنك تعطيل نفسك أو إزالة صلاحيتك الإدارية.",
      "You cannot disable your own account or remove your admin access."
    ],
    [
      "لا. الطلبات ومستنداتها تجريبية وليست تذاكر صادرة من شركة طيران.",
      ("No. Bookings and documents are demonstrations, not airline-issued "
        + "tickets.")
    ],
    [
      "لا. خيارات الدفع في هذه النسخة توضيحية ولا تنفذ عملية دفع فعلية.",
      ("No. Payment options in this version are illustrative and do not "
        + "process real payments.")
    ],
    [
      ("لا، الأسعار من إعدادات الإدارة، والحجوزات والدفع في النسخة الحالية "
        + "تجريبية."),
      ("No. Prices are configured by the admin, and bookings and payments in "
        + "this version are demonstrations.")
    ],
    ["لكل رحلة.", "For every journey."],
    ["لم تطلب تغيير كلمة المرور؟", "Did not request a password change?"],
    ["لماذا تبحث عن رحلتك في وجهة؟", "Why search for your journey with Wijha?"],
    ["لماذا وجهة؟", "Why Wijha?"],
    ["ليس لديك صلاحية لهذا الإجراء.", "You do not have permission for this action."],
    ["محاولات كثيرة. حاول بعد 15 دقيقة.", "Too many attempts. Try again in 15 minutes."],
    [
      "محتوى الأسئلة طويل جدًا؛ قلّل عدد الأسئلة أو طول الإجابات.",
      ("FAQ content is too long. Reduce the number of questions or answer "
        + "length.")
    ],
    ["مخزون الغرفة أقل من الحجوزات القائمة.", "Room inventory is below existing bookings."],
    ["مدة الرحلة:", "Flight duration:"],
    ["موعد الرحلة انتهى أو لا تعمل الرحلة في التاريخ المحدد. اختر موعدًا آخر.", "The flight has departed or does not operate on the selected date. Choose another date."],
    ["راجع شركة الطيران والتوقيت والمدة وجدول التشغيل والتاريخ.", "Check the airline, time, duration, operating schedule, and date."],
    [
      ("مرحبًا، تلقّينا طلبًا لإعادة تعيين كلمة مرور حسابك في وجهة. استخدم "
        + "رمز التحقق التالي في الموقع لإكمال العملية."),
      ("Hello, we received a request to reset your Wijha password. Enter the "
        + "following verification code on the site to continue.")
    ],
    ["معلومات مفيدة", "Useful information"],
    ["مكان مميز", "A special place"],
    ["من: مدينة أو مطار", "From: city or airport"],
    [
      "موعد الرحلة التالية يجب أن يكون بعد وصول الرحلة السابقة.",
      "The next flight must depart after the previous flight arrives."
    ],
    ["نصوص الشرائح طويلة جدًا؛ قلّل طولها.", "Slide text is too long. Shorten it."],
    ["وجهات تستحق رحلتك", "Destinations worth your journey"],
    ["وجهات رائجة", "Popular destinations"],
    ["وجهات متنوعة", "Diverse destinations"],
    ["وجهات مميزة", "Featured destinations"],
    ["وحكايات كثيرة.", "And countless stories."],
    ["وقت يجمعكم", "Time together"],
    [
      "ويُستخدم مرة واحدة فقط. عند طلب رمز جديد، يصبح الرمز السابق غير صالح.",
      ("It can be used only once. Requesting a new code invalidates the "
        + "previous code.")
    ],
    ["يجب الاحتفاظ بشريحة واحدة على الأقل.", "Keep at least one slide."],
    [
      "يعرض الموقع السعر التجريبي لليوم المختار في تفاصيل الحجز.",
      ("The site displays the demo price for the selected date in booking "
        + "details.")
    ],
    ["١٠ دقائق", "10 minutes"],
    ["· الكيلو الإضافي:", "· Extra kilogram:"],
    ["· انتهاء الجواز", "· Passport expiry"],
    [
      "© وجهة · رسالة أُرسلت تلقائيًا، يُرجى عدم الرد عليها.",
      "© Wijha · Automated message. Please do not reply."
    ],
    ["مراحل الرحلة والتوقفات", "Flight segments and connections"],
    [
      ("عدد المراحل يساوي عدد التوقفات + 1. مطار البداية والنهاية من الحقول "
        + "أعلاه."),
      ("The number of segments equals stops plus one. Origin and destination "
        + "airports are set above.")
    ],
    ["المرحلة", "Segment"],
    ["مطار التوقف", "Connection airport"],
    ["شركة الطيران المشغلة", "Operating airline"],
    ["رقم رحلة المرحلة", "Segment flight number"],
    ["وقت الطيران بالدقائق", "Flying time in minutes"],
    ["اسم مطار التوقف", "Connection airport name"],
    ["إضافة 3 رحلات توقف تجريبية", "Add 3 demo connecting flights"],
    ["توقفان أو أقل", "Up to two stops"],
    ["تغيير شركة الطيران", "Change of airline"],
    ["الأوقات بالتوقيت المحلي لكل مطار.", "Times are local to each airport."],
    [
      "راجع مطارات التوقف ومناطقها الزمنية ومدة الانتظار.",
      "Check connection airports, time zones and waiting times."
    ],
    [
      "راجع شركة الطيران ورقم الرحلة ومدة كل مرحلة ومطاراتها.",
      "Check the airline, number, duration and airports for every segment."
    ],
    ["إجمالي وقت الطيران يتجاوز 30 ساعة.", "Total flying time exceeds 30 hours."],
    ["رحلات توقف تجريبية.", "demo connecting flights."],
    ["تمت إضافة", "Added"],
    [
      "رحلة توقف تجريبية للتوضيح، ليست رحلة فعلية معروضة للبيع.",
      "Illustrative demo connecting flight, not an actual flight for sale."
    ],
    ["جدة إلى لندن عبر القاهرة", "Jeddah to London via Cairo"],
    ["الرياض إلى بانكوك عبر دبي", "Riyadh to Bangkok via Dubai"],
    ["جدة إلى لندن عبر الرياض والقاهرة", "Jeddah to London via Riyadh and Cairo"],
    ["حاول إضافة الرحلات مرة أخرى.", "Try adding the flights again."],
    ["توقف واحد فقط", "Exactly one stop"],
    ["توقفان فقط", "Exactly two stops"],
    ["كتالوج شركات الطيران العالمي", "Global airline catalog"],
    ["متاحة لاختيار الرحلات", "Available for flights"],
    ["حفظ شركة الطيران", "Save airline"],
    ["بحث بالاسم أو الرمز", "Search by name or code"],
    ["كل الدول", "All countries"],
    ["حالة الإتاحة", "Availability"],
    ["كل الشركات", "All airlines"],
    ["متاحة للرحلات", "Available for flights"],
    ["غير متاحة للرحلات", "Unavailable for flights"],
    ["مصدر الكتالوج:", "Catalog source:"],
    [
      "لقطة مرجعية وليست قائمة تشغيل حية.",
      "Reference snapshot, not a live operating airline list."
    ],
    [
      ("شركة مطابقة · البيانات المرجعية تشمل شركات تاريخية؛ حالة المصدر ليست "
        + "تحققًا من التشغيل الحالي."),
      ("matching airlines · Reference data includes historical airlines; "
        + "source status does not verify current operations.")
    ],
    ["إضافة الأمثلة التجريبية للرحلات", "Add sample flights"],
    ["توقف واحد", "1 stop"],
    ["توقفان", "2 stops"],
    ["نوع مسار الرحلة", "Flight route type"],
    ["مسار رحلتك بالتوقفات", "Your connecting route"],
    ["تغيير الشركة", "Change airline"],
    ["نفس الشركة", "Same airline"],
    ["بعد التوقف:", "Next airline:"],
    ["تمت إعادة ضبط الفلاتر — عرض", "Filters reset — showing"],
    ["توزيع الضيوف على الغرف", "Guests per room"],
    ["الغرفة", "Room"],
    ["تفصيل السعر", "Price breakdown"],
    ["سعر الغرف لجميع الليالي", "Rooms for all nights"],
    ["رسوم الأطفال", "Child fees"],
    ["رسوم الخدمة", "Service fee"],
    ["رسوم التنظيف", "Cleaning fee"],
    ["الضريبة", "Tax"],
    ["مشمولة", "Included"],
    ["الإجمالي النهائي", "Final total"],
    ["السعر لكل ليلة", "Nightly price"],
    ["الوجبات", "Meals"],
    ["كل الوجبات", "All meal plans"],
    ["بدون وجبات", "Room only"],
    ["نصف إقامة", "Half board"],
    ["إقامة كاملة", "Full board"],
    ["شامل جميع الوجبات", "All inclusive"],
    ["الإلغاء المجاني", "Free cancellation"],
    ["الإلغاء المجاني حتى", "Free cancellation until"],
    ["بعد الموعد تطبق سياسة الفندق.", "Hotel policy applies after the deadline."],
    ["عرض الموقع على الخريطة", "View location on map"],
    ["إغلاق الصورة", "Close photo"],
    ["خط العرض", "Latitude"],
    ["خط الطول", "Longitude"],
    ["نسبة الضريبة %", "Tax rate %"],
    ["رسوم الخدمة لكل إقامة", "Service fee per stay"],
    ["رسوم التنظيف لكل إقامة", "Cleaning fee per stay"],
    ["نوع وعدد الأسرّة", "Bed types and count"],
    ["مساحة الغرفة بالمتر المربع", "Room area in square metres"],
    ["الإلغاء المجاني قبل الوصول بعدد أيام", "Free cancellation days before arrival"],
    ["رسوم الطفل المؤهل لكل ليلة", "Eligible child fee per night"],
    ["تبدأ رسوم الطفل من عمر", "Child fees start at age"],
    ["احتساب الضريبة", "Tax calculation"],
    ["الضريبة تضاف للسعر", "Tax added to price"],
    ["الضريبة مشمولة في السعر", "Tax included in price"],
    ["خطة الوجبات", "Meal plan"],
    ["وصف الغرفة", "Room description"],
    ["مرافق الغرفة مفصولة بفاصلة", "Room amenities, comma-separated"],
    ["صور الغرفة: رابط HTTPS في كل سطر", "Room photos: one HTTPS URL per line"],
    [
      "توزيع الغرف لا يطابق العدد الإجمالي للضيوف.",
      "Room allocations must match the total guest count."
    ],
    ["كل غرفة تحتاج بالغًا واحدًا على الأقل.", "Each room needs at least one adult."],
    ["راجع توزيع الضيوف على الغرف.", "Check the room guest allocation."],
    ["عدد الضيوف في إحدى الغرف يتجاوز سعتها.", "Guest count exceeds the capacity of a room."],
    ["بيانات التفاصيل أطول من المسموح.", "Details exceed the allowed length."],
    [
      "راجع الرسوم ومساحة الغرفة وسياسة الإلغاء.",
      "Check the fees, room area and cancellation policy."
    ],
    ["إحداثيات الموقع غير صحيحة.", "Invalid map coordinates."],
    ["نوع الضريبة غير صحيح.", "Invalid tax mode."],
    ["خطة الوجبات غير صحيحة.", "Invalid meal plan."],
    ["الأيام والأعمار أعداد صحيحة.", "Days and ages must be whole numbers."],
    ["المرافق", "Amenities"],
    ["م²", "m²"],
    ["شامل الضرائب والرسوم", "Includes taxes and fees"],
    ["واي فاي", "Wi-Fi"],
    ["مسبح", "Pool"],
    ["مواقف", "Parking"],
    ["تكييف", "Air conditioning"],
    ["شرفة", "Balcony"],
    ["بنجهّز رحلتك…", "Preparing your trip…"],
    ["فنادق", "Hotels"],
    ["تحتاج تعرف أكثر؟", "Need more information?"],
    ["رسوم الطفل لكل ليلة:", "Child fee per night:"],
    ["من عمر", "From age"]
  ];
  pairs.push(
    ["إدارة العمليات", "Operations"],
    ["إدارة وجهة", "Wijha Administration"],
    ["الإدارة", "Administration"],
    ["وجهة", "Wijha"],
    ["لوحة الإدارة", "Admin dashboard"],
    ["نظرة عامة", "Overview"],
    ["الرئيسية", "Home"],
    ["الحجوزات والمخزون", "Bookings & inventory"],
    ["المال والأعمال", "Finance & business"],
    ["إدارة النظام", "System management"],
    ["الحجوزات", "Bookings"],
    ["إدارة الحجوزات", "Booking management"],
    ["العروض", "Offers"],
    ["تقويم الرحلات", "Travel calendar"],
    ["الفنادق والغرف", "Hotels & rooms"],
    ["الفنادق", "Hotels"],
    ["إدارة الفنادق", "Hotel management"],
    ["المحاسبة", "Accounting"],
    ["الإحصائيات", "Statistics"],
    ["التقارير", "Reports"],
    ["التسعير والأمتعة", "Pricing & baggage"],
    ["العملاء", "Customers"],
    ["شركات الطيران", "Airlines"],
    ["الموظفون", "Staff"],
    ["إدارة الموظفين", "Staff management"],
    ["سجل التعديلات", "Audit log"],
    ["محتوى الرئيسية", "Homepage content"],
    ["شرائح الرئيسية", "Homepage slides"],
    ["الأسئلة الشائعة", "FAQs"],
    ["الخدمات والتطوير", "Services & development"],
    ["قائمة الإدارة", "Admin menu"],
    ["إغلاق القائمة", "Close menu"],
    ["فتح قائمة الإدارة", "Open admin menu"],
    ["القائمة", "Menu"],
    ["النظام يعمل", "System operational"],
    ["واجهة الإدارة", "Admin interface"],
    ["خروج", "Log out"],
    ["تفعيل الوضع الداكن", "Enable dark mode"],
    ["تفعيل الوضع الفاتح", "Enable light mode"],
    ["حفظ", "Save"],
    ["إضافة", "Add"],
    ["إضافة جديد", "Add new"],
    ["تعديل", "Edit"],
    ["حذف", "Delete"],
    ["إلغاء", "Cancel"],
    ["بحث", "Search"],
    ["تصفية", "Filter"],
    ["إعادة ضبط", "Reset"],
    ["عرض", "View"],
    ["الإجراءات", "Actions"],
    ["الحالة", "Status"],
    ["التاريخ", "Date"],
    ["الاسم", "Name"],
    ["البريد الإلكتروني", "Email address"],
    ["رقم الجوال", "Mobile number"],
    ["المدينة", "City"],
    ["السعر", "Price"],
    ["الكمية", "Quantity"],
    ["العنوان", "Title"],
    ["الوصف", "Description"],
    ["من", "From"],
    ["إلى", "To"],
    ["المغادرة", "Departure"],
    ["الوصول", "Arrival"],
    ["مباشر", "Direct"],
    ["نشط", "Active"],
    ["غير نشط", "Inactive"],
    ["مؤكد", "Confirmed"],
    ["معلق", "Pending"],
    ["ملغي", "Cancelled"],
    ["لا توجد نتائج", "No results found"],
    ["لا توجد بيانات", "No data available"],
    ["التالي", "Next"],
    ["السابق", "Previous"],
    ["صفحة", "Page"],
    ["من إجمالي", "of"],
    ["الكل", "All"],
    ["اختر", "Select"],
    ["اختر الحالة", "Select status"],
    ["التفاصيل", "Details"],
    ["ملاحظات", "Notes"],
    ["رقم الحجز", "Booking number"],
    ["رقم الطلب", "Order number"],
    ["تسجيل الدخول", "Sign in"],
    ["كلمة المرور", "Password"],
    ["اسم المستخدم", "Username"],
    ["تم الحفظ بنجاح", "Saved successfully"],
    ["تم التحديث بنجاح", "Updated successfully"],
    ["هل أنت متأكد؟", "Are you sure?"],
    ["نعم", "Yes"],
    ["لا", "No"]
  );
  const dictionary = new Map(pairs);
  const escapeRegExp = s => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  const compilePattern = () => new RegExp(
    '(?<![\\p{Script=Arabic}])(?:' + [...dictionary.keys()].sort((a, b) =>
      b.length - a.length).map(escapeRegExp).join('|') + ')(?![\\p{Script=Arabic}])',
    'gu'
  );
  let pattern = compilePattern();
  const translate = s => String(s).replace(pattern, key => dictionary.get(key)).replace(
        /(\d{1,2}:\d{2})\s*ص(?=\s|$)/g,
        '$1 AM'
      ).replace(
      /(\d{1,2}:\d{2})\s*م(?=\s|$)/g,
      '$1 PM'
    ).replace(
    /،/g,
    ','
  );
  window.wijhaTranslateText = translate;
  const excluded = node => node.parentElement?.closest('script,style,svg,textarea,[data-no-translate]');
  function textNode(node) {
    if (!excluded(node)) {
      const value = translate(node.nodeValue);
      if (value !== node.nodeValue)
        node.nodeValue = value;
    }
  }
  function attributes(el) {
    for (const attr of ['placeholder', 'aria-label', 'alt', 'title'])
      if (el.hasAttribute(attr)) {
      const old = el.getAttribute(attr),
        value = translate(old);
      if (value !== old)
        el.setAttribute(attr, value);
    }
  }
  window.wijhaTranslateFragment = root => {
    if (root.nodeType === 3) {
      textNode(root);
      return;
    }
    if (root.nodeType !== 1)
      return;
    if (root.matches('script,style,svg,textarea,[data-no-translate]'))
      return;
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    while (walker.nextNode())
      textNode(walker.currentNode);
    attributes(root);
    root.querySelectorAll('[placeholder],[aria-label],[alt],[title]').forEach(attributes);
  };
  window.wijhaTranslateFragment(document.body);
  document.title = translate(document.title);
  fetch('/assets/catalog-translations.json', { credentials: 'same-origin' })
    .then(response => response.ok ? response.json() : null)
    .then(catalog => {
      if (!catalog || typeof catalog !== 'object')
        return;
      for (const [source, english] of Object.entries(catalog))
        if (typeof english === 'string' && !dictionary.has(source))
          dictionary.set(source, english);
      pattern = compilePattern();
      window.wijhaTranslateFragment(document.body);
      document.title = translate(document.title);
    })
    .catch(() => {});
  new MutationObserver(records => {
    for (const record of records) {
      if (record.type === 'attributes')
        attributes(record.target);else if (record.type === 'characterData')
        textNode(record.target);else record.addedNodes.forEach(window.wijhaTranslateFragment);
    }
  }).observe(document.body, {
    subtree: true,
    childList: true,
    characterData: true,
    attributes: true,
    attributeFilter: ['placeholder', 'aria-label', 'alt', 'title']
  });
})();
