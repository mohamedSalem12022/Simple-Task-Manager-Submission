# قاعدة البيانات

اتبعت مراجعة lc:find-n-plus-one العلاقة من قائمة المهام إلى العرض. تحمل TaskController::index العلاقة categories مسبقًا وتطلب عدادي المهام الفرعية عبر withCount. تكرار استعلامات الشارات ثابت لكل طلب، وتصنيفه N+1 سيكون تشخيصًا خاطئًا. في المقابل تنفذ عملية bulk تحديثات منفردة للمجموعة. لم تُقَس هذه العملية ضمن أرقام لوحة المتابعة.

أكد سجل SQL كلفة حذف روابط التصنيف صراحة، وأثبت اختبار يحذف تصنيفًا له مهمة أن قيد cascade ينظف جدول الربط تلقائيًا مع بقاء المهمة.

يمكن فحص خطة الشارات في SQLite باستخدام:

```sql
EXPLAIN QUERY PLAN SELECT COUNT(CASE WHEN due_date < '2026-12-12' THEN 1 END)
FROM tasks WHERE user_id = 1 AND is_completed = 0;
```

قبل ترحيل الفهرس عرض SQLite عبارة SCAN tasks، وبعده عرض SEARCH tasks USING COVERING INDEX tasks_owner_status_due (user_id=? AND is_completed=?). يطابق ترتيب الأعمدة قيدي المساواة ثم تاريخ الاستحقاق المستخدم في التجميع. هذه نتيجة لخطة SQLite المحلية.
