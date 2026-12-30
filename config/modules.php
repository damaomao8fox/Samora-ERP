<?php

// These are product options, not user permissions. Turning an option on never
// grants a role, changes a balance, or modifies existing operational records.
return [
    'core' => ['dashboard', 'product', 'shop', 'crm', 'report'],
    'aliases' => [
        'bgc' => 'events', 'school' => 'education', 'educ' => 'education', 'hfn' => 'education',
        'team' => 'appointments', 'calendar' => 'collaboration', 'project' => 'collaboration',
        'todo' => 'collaboration', 'hr' => 'recruitment', 'document' => 'documents',
        'accounting' => 'legacy_finance',
    ],
    'optional' => [
        'education' => ['label' => '教育与招生', 'description' => '院校、课程与招生申请。'],
        'events' => ['label' => '活动组织', 'description' => '赞助商、组委会与活动联系人。'],
        'cms' => ['label' => '企业网站与内容管理', 'description' => '网页、文章、导航、主题与图库；关闭不影响商品和订单。'],
        'marketing' => ['label' => '营销互动', 'description' => '网站联系留言、客户评价与邮件订阅。'],
        'catering' => ['label' => '餐饮经营', 'description' => '餐饮桌台、堂食与外带业务；普通销售不受影响。'],
        'recruitment' => ['label' => '招聘', 'description' => '岗位招聘信息与招聘前台。'],
        'appointments' => ['label' => '服务预约', 'description' => '预约服务团队、可预约时段与预约记录。'],
        'collaboration' => ['label' => '日历与内部协作', 'description' => '日历、待办与内部公告。'],
        'documents' => ['label' => '共享资料库', 'description' => '共享文档和网址链接，不影响业务单据。'],
        'legacy_finance' => ['label' => '旧版财务界面', 'description' => '查看或使用旧会计及 VAT 模块；中国会计账套、税务和交易流水始终保留。'],
    ],
];
