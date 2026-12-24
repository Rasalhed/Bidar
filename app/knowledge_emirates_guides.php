<?php
declare(strict_types=1);

// Operational prompts for local checks. A single advisory can cover several tasks.
function emirates_guide_sources(): array
{
    return [
        'storm' => ['https://adafsa.gov.ae/en/mediahub/news/Pages/29032026.aspx',
            'ADAFSA Issues Vital Guidelines to Protect Agricultural Production and Livestock Following Adverse Weather', 2026],
        'soil' => ['https://ead.gov.ae/-/media/Project/EAD/EAD/Documents/Resources/Soil-Salinity-Management-Plan.pdf#page=67',
            'Environment Agency – Abu Dhabi, Soil Salinity Management Plan, Farm Irrigation Management, p. 133', 0],
        'palm' => ['https://www.biosaline.org/sites/default/files/2023-11/date-palm-guideline.pdf#page=2',
            'ICBA, How much water do date palms need? Research on irrigation requirements in biosaline environments', 2023],
        'consult' => ['https://www.adafsa.gov.ae/ar/work/agricultural-sustainability/Pages/agricultural-guidance.aspx',
            'Abu Dhabi Agriculture and Food Safety Authority – Agricultural Guidance', 0],
    ];
}

function emirates_guide_notes(): array
{
    return [
        'uae-guide-rain-drainage' => ['فحص تجمّع مياه الأمطار قبل استئناف الري', 'Checking standing water before irrigation resumes',
            'بعد انحسار العاصفة وعندما يصبح الوصول آمناً، حدّد الأحواض المغمورة على الخريطة وسجّل وقت انحسار الماء عن كل حوض. راجع مخارج الصرف وأحِل الانسدادات إلى مسؤول الصيانة. تحقّق من رطوبة منطقة الجذور قبل إعادة تشغيل البرنامج التلقائي لكل قطاع.',
            'Once the storm has passed and access is safe, mark flooded beds and record when each clears. Check drainage outlets and report blockages to the maintenance team. Check root-zone moisture in each zone before resuming automatic irrigation.',
            'storm', ''],
        'uae-guide-rain-supply' => ['تتبّع انقطاع الماء بعد الرياح والأمطار', 'Tracing a supply failure after wind and rain',
            'تحقّق من وصول الماء عند مدخل المزرعة ومن احتفاظ الخزان بالماء. افحص مسار الإمداد بحثاً عن تسرّب ظاهر، ثم اختبر وصول الماء في أول خط الري وآخره. سجّل آخر نقطة وصلها الماء وأول نقطة جافة. أبلغ مسؤول الشبكة المشتركة إذا كان الخلل قبل مدخل المزرعة.',
            'Check whether water arrives at the farm inlet and whether the tank holds it. Look for visible leaks along the supply route, then compare delivery at the first and last outlets. Record the last working point and first dry point. Report an upstream failure to the shared network operator.',
            'storm', ''],
        'uae-guide-rain-harvest' => ['مراجعة موعد حصاد البطاطس بعد المطر', 'Reviewing a potato harvest after rain',
            'راجع موعد الحصاد بعد هطول الأمطار، وميّز الصفوف التي ظلّت مغمورة. انتظر جفاف المحصول وافحص درنات من كل قطاع بحثاً عن تلف. اعزل الدفعات المتضررة وسجّل مصدرها. عند احتمال تلوّث المحصول بمياه السيول، اطلب رأي الجهة المحلية المختصة قبل تداوله.',
            'Review the picking calendar after rain and flag rows that stayed submerged. Wait for the crop to dry and check tubers from each block for damage. Separate affected lots and record their origin. If floodwater contamination is possible, seek local food safety advice before releasing produce.',
            'storm', 'potato'],
        'uae-guide-salt-crust' => ['متابعة القشرة الملحية على سطح الحوض', 'Tracking surface salt crusts',
            'صوّر القشرة وحدّد امتدادها بالنسبة إلى حدود البلل. عند تأكيد تراكم الأملاح، قارن موضعاً تغطّيه بقايا نباتية مناسبة بموضع مكشوف في الحوض نفسه لتقدير أثر التبخر. تابع ملوحة التربة عند عمق ثابت، فاختفاء القشرة وحده لا يكفي للحكم على منطقة الجذور.',
            'Photograph the crust and mark its extent relative to the wetted area. If testing confirms salt accumulation, compare a suitably mulched patch with an uncovered patch in the same bed to assess evaporation effects. Keep checking salinity at a consistent depth even if the surface clears.',
            'soil', ''],
        'uae-guide-water-allocation' => ['توزيع مصادر الماء على القطاعات حسب تحمّل الملوحة', 'Matching water sources to irrigation zones',
            'رتّب مصادر الماء حسب نتائج التوصيل الكهربائي الحديثة، وحدّد لكل قطاع نوع المحصول ومدى حساسيته للملوحة ونتيجة تحليل التربة. ابدأ بمراجعة القطاعات الحساسة التي تتلقى مياهاً أعلى ملوحة. تحقّق من مسار الصمامات وصلاحية المصدر للمحصول محلياً قبل أي تبديل.',
            'Rank sources by recent electrical conductivity readings. Match each zone to its crop, salt sensitivity and soil test. Review sensitive crops receiving the saltiest water first. Trace valve connections and confirm that the alternative source is locally suitable for that crop before switching.',
            'soil', ''],
        'uae-guide-palm-wetting' => ['فحص انتشار البلل حول جذور النخلة', 'Checking the wetted area around a date palm',
            'حدّد امتداد السعف على مخطط الحوض ومواضع النقّاطات أو الفوّارات. بعد رية عادية قارن الرطوبة في أكثر من اتجاه وعمق ضمن منطقة الجذور. إذا بقي جانب جافاً فتحقّق من توزيع المخارج وتصريفها قبل إطالة ري جميع النخيل في القطاع.',
            'Mark the spread of the fronds and the drippers or bubblers on the basin plan. After an ordinary cycle, compare moisture in several directions and at different depths in the root zone. If one side stays dry, check outlet positions and flow before extending irrigation for the whole palm block.',
            'palm', 'date'],
        'uae-guide-palm-leaching' => ['تقدير جدوى غسل أملاح بستان النخيل', 'Checking whether salt leaching is feasible for palms',
            'قبل إضافة رية لغسل الأملاح، راجع ملوحة ماء البئر وماء المصدر الأفضل المتاح وتكلفة توفيره. حدّد منفذ الصرف وتحقّق من وجود طبقة تعيق مرور الماء. اعرض هذه البيانات على مختص محلي لتقييم الجدوى إذا كان الماء الأفضل محدوداً أو الصرف ضعيفاً.',
            'Before budgeting extra water to leach salts, compare well salinity with the best available alternative and its cost. Locate the drainage outlet and check for layers restricting water movement. Ask a local specialist to assess feasibility if better water is scarce or drainage is poor.',
            'palm', 'date'],
        'uae-guide-remote-review' => ['إعداد صور لاستشارة زراعية عن بُعد', 'Preparing photographs for a remote crop consultation',
            'أرفق صورة للصف وأخرى للنبات كاملاً ولقطة مقرّبة للجزء المتأثر. اذكر رمز النبات وتاريخ ظهور التغيّر وعدد النباتات المتأثرة وآخر تعديل في الري. اطلب من مختص محلي مراجعة الاحتمالات وتحديد ما يحتاج إلى فحص ميداني. احتفظ بتاريخ الرد وموعد المتابعة.',
            'For a photo consultation, include the row, the whole plant and a close view of the affected part. Add plant ID, first observation date, number affected and any recent irrigation change. Ask a local adviser which possibilities need a field check. Save the response date and the next inspection date.',
            'consult', ''],
    ];
}

function emirates_protocols(): array
{
    $sources = emirates_guide_sources();
    $rows = emirates_guide_notes();
    foreach ($rows as $slug => $row) {
        $rows[$slug][4] = $sources[$row[4]][0];
    }
    return $rows;
}

function emirates_protocol_citations(): array
{
    $sources = emirates_guide_sources();
    $citations = [];
    foreach (emirates_guide_notes() as $slug => $row) {
        $citations[$slug] = array_slice($sources[$row[4]], 1);
    }
    return $citations;
}
