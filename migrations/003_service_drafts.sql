INSERT INTO content_workflow (kind, slug, state, draft)
SELECT 'uslugi', candidate.slug, 'draft', JSON_OBJECT('title', candidate.title, 'intro', candidate.intro, 'detail', candidate.detail)
FROM (
 SELECT 'roboty-w-pasie-drogowym' AS slug, 'Roboty brukarskie w pasie drogowym' AS title,
        'Zakres do potwierdzenia przed publikacją.' AS intro,
        'Zweryfikować warunki zarządcy drogi, dostępny sprzęt, wymagane uzgodnienia i organizację ruchu.' AS detail
 UNION ALL
 SELECT 'zasilanie-urzadzen-wjazdowych', 'Przyłącza zasilające do urządzeń wjazdowych',
        'Zakres do potwierdzenia przed publikacją.',
        'Ustalić zakres prac elektrycznych, wymagane kwalifikacje, pomiary i odpowiedzialność za odbiór.'
 UNION ALL
 SELECT 'specjalistyczne-systemy-alarmowe', 'Specjalistyczne instalacje alarmowe',
        'Zakres do potwierdzenia przed publikacją.',
        'Zweryfikować wymagania inwestora, dokumentację techniczną, kompetencje i warunki odbioru dla obiektów o podwyższonych wymaganiach.'
) AS candidate
WHERE NOT EXISTS (SELECT 1 FROM content WHERE kind = 'uslugi' AND slug = candidate.slug)
  AND NOT EXISTS (SELECT 1 FROM content_workflow WHERE kind = 'uslugi' AND slug = candidate.slug);
