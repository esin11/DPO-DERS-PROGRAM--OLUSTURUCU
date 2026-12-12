# Gereksinim – Test İzlenebilirlik Tablosu

| Gereksinim | Kanıt |
|---|---|
| Hoca aynı anda iki derste olamaz | ConflictCheckerServiceTest::test_detects_teacher_conflict, SchedulerServiceTest::test_no_teacher_double_booking |
| Derslikte aynı anda tek ders | ConflictCheckerServiceTest::test_detects_room_conflict |
| Grup aynı anda iki derste olamaz | ConflictCheckerServiceTest::test_detects_group_conflict |
| Derslik kapasitesi | ConflictCheckerServiceTest::test_detects_capacity_violation |
| Hoca müsaitliği | SchedulerServiceTest::test_generated_schedule_respects_teacher_availability |
| Çakışmasız üretim | SchedulerServiceTest::test_generated_schedule_has_no_conflicts |
| 10 saniyeden kısa | SchedulerServiceTest::test_generation_completes_within_time_limit |
| Çözümsüzlükte neden | SchedulerServiceTest::test_no_solution_exception_contains_reasons, QualityRulesTest::test_reports_teacher_without_enough_free_hours |
| Dersler haftaya yayılır | QualityRulesTest::test_group_hours_are_spread_over_the_week |
| Girdi doğrulama | QualityRulesTest (validator testleri) |
| Giriş, rol, CSRF, içe aktarma, 375 px | Elle / tarayıcı senaryosu (otomatik birim testi yok) |
