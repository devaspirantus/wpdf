# نموذج البيانات — MVP

> هذه الأسماء الوحيدة المسموحة. لا تخترع أسماء جداول أو أعمدة جديدة.
> المعمارية: MVC — الموديلات في app/Models/، الـControllers في app/Http/Controllers/،
> والـViews في resources/views/. راجع AGENTS.md قسم Architecture.
> نماذج التقييم ترتبط بالمهن، ويحفظ ملف العامل نسخة ثابتة من النموذج المختار. اعتمد هذا المخطط قبل تنفيذ بقية مهام M6 في `docs/PLAN.md`.

## خريطة التسمية
| المصطلح | الموديل | الجدول |
|---|---|---|
| ملف العامل | WorkerCase | worker_cases |
| زيارة محطة | StationVisit | station_visits |
| مستند/صورة | Document | documents |
| التقييم | Evaluation | evaluations |
| نموذج التقييم | EvaluationTemplate | evaluation_templates |
| المهنة | Profession | professions |
| إرجاع | CaseReturn | case_returns |
| مستخدم | User | users |
| فرع | Branch | branches |
| بطاقة مهمة عملية | TaskCard | task_cards |
| تسجيل دخول | Login | logins |

## worker_cases
| العمود | النوع | ملاحظة |
|---|---|---|
| id | bigint | PK |
| full_name | string | اسم العامل |
| branch_id | FK → branches | فرع العامل الذي يختاره موظف الاستقبال (مُلزَم) |
| occupation | string | اسم مهنة موجودة في `professions.name`، مقيّدة بفرع العامل |
| passport_number | string | |
| ticket_number | string | UNIQUE |
| status | enum | reception / theory / practical / review / completed / returned / cancelled |
| has_theory | boolean | default true — يحدد مرور العامل بمحطة النظرية |
| has_practical | boolean | default true — يحدد مرور العامل بمحطة العملية |
| evaluation_template_id | nullable FK → evaluation_templates | النموذج المختار في العملي، ولا يسمح بحذف النموذج المستخدم |
| evaluation_template_snapshot | nullable json | نسخة ثابتة من اسم النموذج ومعاييره وقت اختياره |
| country_id_number | nullable double | رقم الهوية في بلد الإقامة — يُعبأ في الاستقبال، غير إلزامي |
| previous_residency_number | nullable double | رقم الإقامة السابقة — يُعبأ في الاستقبال، غير إلزامي |
| has_participation | nullable boolean | سبق المشاركة (Yes/No) — يُعبأ في الاستقبال، غير إلزامي |
| lab_type | nullable string | نوع المختبر — يُعبأ في الاستقبال، غير إلزامي |
| project_name | nullable string | اسم المشروع — يُعبأ في الاستقبال، غير إلزامي |
| created_at / updated_at | timestamp | |

## evaluation_templates
| العمود | النوع | ملاحظة |
|---|---|---|
| id | bigint | PK |
| name | string | اسم النموذج الذي يظهر للاستقبال والعملي (حد أقصى 255 حرفاً) |
| criteria | json | قائمة مرتبة من الأقسام `{title, criteria}`؛ `criteria` قائمة مرتبة من نصوص المعايير |
| created_at / updated_at | timestamp | |

لضمان ظهور نموذج التقييم كاملاً في PDF ذي الصفحتين، يقبل النموذج حتى 4 أقسام و13 معياراً إجمالاً؛ عنوان القسم حتى 80 حرفاً ونص المعيار حتى 120 حرفاً.

## professions
 | العمود | النوع | ملاحظة |
 |---|---|---|
 | id | bigint | PK |
 | name | string | اسم مهنة **فريد عالمياَ** (فريد في `name`)، ينشئه المدير مع اختيار واحد أو أكثر من الفروع |
 | requires_theory | boolean | default true — تتطلب المهنة محطة الاختبار النظري |
 | requires_practical | boolean | default true — تتطلب المهنة محطة الاختبار العملي (يجب أن تكون محطة واحدة على الأقل) |
  | created_at / updated_at | timestamp | |

  تُمثَّل المهن متعددة الفروع عبر جدول الرابط `profession_branches` (علاقة N:M مع `branches`)؛ المهنة الواحدة تُستخدم في فروع عدة. عند تحويل المهن القديمة من فرع واحد إلى هذا النموذج، تبقى أسماؤها فريدة عالمياَ: إن تكرّر الاسم بين فرعين، يُلاحق الاسم باسم الفرع للمهن اللاحقة. تقيّد `worker_cases.occupation` باختيار فرعي: يجب أن تكون المهنة مرتبطة بفرع العامل عبر `profession_branches`.

  تُثبّت محطات المهنة (`requires_theory` / `requires_practical`) لحظة إنشاء ملف العامل كنسخة في `worker_cases.has_theory` / `has_practical`؛ لا يؤثر تغيير إعدادات المهنة على الملفات القائمة. لا تُحذف مهنة مرتبطة بملفات عامل في أيّ من فروعها، ويُنظَّف ربطها من `evaluation_template_professions` و`profession_branches` عند حذفها.

## profession_branches
| العمود | النوع | ملاحظة |
|---|---|---|
| profession_id | FK → professions | cascade delete |
| branch_id | FK → branches | cascade delete |
| created_at / updated_at | timestamp | |

المفتاح الفريد `(profession_id, branch_id)` يمنع ربط المهنة نفسها بالفرع نفسه أكثر من مرة.

## evaluation_template_professions
| العمود | النوع | ملاحظة |
|---|---|---|
| evaluation_template_id | FK → evaluation_templates | |
| profession | string | اسم مهنة موجودة في `professions.name` |
| evaluation_template_id + profession | unique | يمنع تكرار ربط المهنة بالنموذج نفسه |

## documents
| العمود | النوع | ملاحظة |
|---|---|---|
| id | bigint | PK |
| case_id | FK → worker_cases | |
| station | enum | reception / theory / practical |
| type | string | worker_photo / passport / ticket / theory_photo / practical_photo |
| path | string | مسار الصورة في التخزين الخاص |
| created_by | FK → users | مين صوّرها |
| created_at | timestamp | |

## evaluations
| العمود | النوع | ملاحظة |
|---|---|---|
| id | bigint | PK |
| case_id | FK → worker_cases | UNIQUE (تقييم واحد لكل ملف) |
| scores | json | درجات 0–5 مرقمة بحسب ترتيب معايير نسخة النموذج المحفوظة في ملف العامل؛ النموذج الحالي يحتفظ بمفاتيح 1–13 |
| evaluator_name | string | |
| evaluator_id_number | string | |
| task_card_id | nullable FK → task_cards | بطاقة المهمة المرجعية الواحدة التي يختارها المقيّم في محطة العملي (إلزامية إذا كانت مهنة العامل مرتبطة ببطاقات)، وتُعرض وحدها في صفحة العملي من الـPDF وفي محطة المراجعة، وتُمسح عند الإرجاع إلى العملي |
| evaluator_signature | mediumText | بيانات توقيع المقيّم (data-URL صورة) |
| worker_signature | mediumText | بيانات توقيع العامل (data-URL صورة) |
| signed_at | timestamp | null = لم يوقّع بعد |
| created_at | timestamp | |

## العلاقات بين نماذج التقييم والملفات
- `evaluation_template_professions` مفتاحه المركب `(evaluation_template_id, profession)`؛ `profession` يجب أن تطابق اسماً في جدول `professions`. يرتبط النموذج بمهنة أو أكثر، ويجوز وجود نماذج متعددة للمهنة الواحدة.
- `WorkerCase` يختار نموذجاً واحداً متوافقاً مع مهنته إذا كان الاختبار العملي مطلوباً، ويحفظ `evaluation_template_snapshot` حتى تبقى المعايير كما اختيرت ولو تغير تعريف النموذج لاحقاً.
- `evaluation_template_snapshot` يحفظ اسم النموذج والأقسام ومعاييرها بالترتيب نفسه لبنية `criteria`. تُسطّح المعايير بالترتيب إلى مفاتيح درجات متتابعة تبدأ من 1.
- `Evaluation` يبقى مرتبطاً بـ`WorkerCase` كما هو؛ تُفسّر درجاته من نسخة النموذج الثابتة المحفوظة على الملف، ولا تُنسخ بيانات النموذج إلى سجل التقييم.
- يمكن للاستقبال تعديل المهنة أثناء الاستقبال أو النظري أو انتظار العملي، بشرط عدم اختيار نموذج أو حفظ تقييم. تُقفل المهنة بعد ذلك أو عند المراجعة أو الاكتمال أو الإرجاع؛ يختار العملي نموذجاً متوافقاً مع المهنة النهائية.
- لا يُحذف نموذج مرتبط بملف عامل؛ تحرير أو حذف النماذج خارج نطاق MVP. أي تغيير مستقبلي على قالب لا يغيّر النسخ المحفوظة على الملفات القائمة.
- تُرحّل المهن الحالية من الإعدادات والملفات وروابط النماذج إلى جدول `professions` دون تغيير البيانات السابقة. تُربط كل مهنة جديدة بالنموذج الافتراضي ذي المعايير الـ13 تلقائياً، ويمكن ربط نماذج أخرى بها.

## station_visits
| العمود | النوع | ملاحظة |
|---|---|---|
| id | bigint | PK |
| case_id | FK → worker_cases | |
| station | enum | reception / theory / practical / review |
| user_id | FK → users | |
| started_at / completed_at | timestamp | لأوقات المحطات في صفحة الـPDF الأولى |

## case_returns
| العمود | النوع | ملاحظة |
|---|---|---|
| id | bigint | PK |
| case_id | FK → worker_cases | |
| returned_to_station | enum | المحطة المرجوع إليها |
| note | text | الملاحظة النصية |
| returned_by | FK → users | موظف رفع البيانات |
| assigned_to | FK → users (nullable) | الموظف المُكلَّف بالإرجاع (صاحب صورة المحطة)، فارغة عند الاستقبال أو بدون صاحب |
| created_at | timestamp | |

## users
| العمود | النوع | ملاحظة |
|---|---|---|
| id, name, email, password | | من Breeze |
| role | enum | reception / theory / practical / review / admin |
| branch_id | nullable FK → branches | قابل للفراغ — فرع المستخدم |

## logins
| العمود | النوع | ملاحظة |
|---|---|---|
| id | bigint | PK |
| user_id | FK → users | يُحذف السجل مع المستخدم cascadeOnDelete (M9.1) |
| ip_address | string | عنوان IP عند تسجيل الدخول |
| user_agent | text | المتصفح/الجهاز عند تسجيل الدخول |
| login_at | timestamp | وقت تسجيل الدخول (سُجّل في `LoginRequest`/`store`) |
| logout_at | nullable timestamp | يُملأ عند تسجيل الخروج؛ فارغة ما دام الدخول مفتوحًا |

## task_cards
| العمود | النوع | ملاحظة |
|---|---|---|
| id | bigint | PK |
| equipment | string | المعدات/الأدوات/مستلزمات المهمة |
| scenario | string | الموقف الذي ستُنفَّذ فيه المهمة |
| steps | text | الخطوات الرئيسية للمهمة |
| difficulty | enum | easy / medium / hard |
| created_at / updated_at | timestamp | |

## task_card_professions
| العمود | النوع | ملاحظة |
|---|---|---|
| task_card_id | FK → task_cards | |
| profession | string | اسم مهنة موجودة في `professions.name` |
| task_card_id + profession | unique | يمنع تكرار ربط المهنة بالبطاقة نفسها |

بطاقات المهام العملية يديرها المدير (إنشاء/تعديل/حذف). في محطة العملي: تُعرض جميع بطاقات مهنة العامل ويُطلب من المقيّم اختيار واحدة بالنقر عليها (المدير والمدقق يريانها بلا اختيار). الاختيار إلزامي إذا كانت المهنة مرتبطة ببطاقات — لا يُحفظ التقييم ولا يُوقّع ولا تُنشأ صفحة العملي من الـPDF قبل اختيار بطاقة مرتبطة بالمهنة نفسها — وتُسجَّل في `evaluations.task_card_id`. تُعرض البطاقة المختارة وحدها في محطة المراجعة وصفحة العملي من الـPDF. تُمسح البطاقة المُختارة (مع التوقيع) عند الإرجاع إلى العملي ويُعاد الاختيار والتوقيع من جديد. إذا لم توجد بطاقات مرتبطة بمهنة العامل تظهر رسالة «لا توجد بطاقات مرجعية لهذه المهنة» ولا يُشترط اختيار. لا تُمحى بطاقة مستخدمة في تقييم، ويُنظَّف ربطها من `task_card_professions` عند حذف مهنتها.

## branches
| العمود | النوع | ملاحظة |
|---|---|---|
| id | bigint | PK |
| name | string | اسم فرع فريد، ينشئه المدير |
| created_at / updated_at | timestamp | |

## قواعد الحالة
- الملف يتحرك بالترتيب فقط: reception → theory → practical → review → completed
- الإرجاع: من review إلى محطة واحدة، والحالة تصير returned، وتُسجّل في case_returns
- التوقيعان يُرسمان على Canvas في المتصفح (Alpine inline) ويُحفظان data-URL صورة (png/jpeg، 2MB كحد أقصى) عبر Action:SignEvaluation
- التقييم يُقفل التعديل عليه لما يمتلى التوقيعان (يُضبط signed_at)، ولا يمكن التوقيع مرتين
- إذا رُجع الملف للعملي: يُمسح التوقيعان (يعود signed_at = null)
- النموذج المرتبط بملف العامل ونسخته المحفوظة يظلان ثابتين خلال الإرجاع وإعادة التقييم.

## فصل الطبقات (MVC)
| الطبقة | المكان | المسؤولية |
|---|---|---|
| Model | app/Models/ | البيانات والعلاقات فقط |
| View | resources/views/ | الواجهة العربية (Blade + Livewire) |
| Controller | app/Http/Controllers/ | استقبال الطلب وتحويله للـAction |
| Action/Service | app/Actions/ أو app/Services/ | منطق العمل الحقيقي |