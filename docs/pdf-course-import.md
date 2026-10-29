# PDF → course import

Admin → **Courses** → open a course → **Import PDF** turns a text-based PDF into
chapters and lessons that students then work through one lesson at a time.

The original PDF is **not** stored; only its text is imported.

## Flow

1. **Extract (browser).** `frontend/src/lib/pdfText.ts` loads PDF.js on demand and
   rebuilds each page's visual lines from the text runs (baseline `y` groups runs
   into a line, wide horizontal gaps become spaces, a vertical gap larger than
   1.35× the median line spacing starts a paragraph). 1 200 pages / 60 MB max.
2. **Detect (server).** The lines POST to `backend/api/admin/import-pdf.php`,
   which calls `gira_pdf_build_import()` in `backend/includes/pdf-chapters.php`:
   - page numbers, dot leaders and rules are discarded;
   - lines repeated on ≥35 % of pages are treated as running headers and dropped;
   - each unit's cover-page contents list is skipped;
   - headings are recognised by family: `Unit/Chapter/Lesson`, `Module/Part`,
     numbered (`1.`), sub-numbered (`1.1`, `3.2.2`);
   - the strongest family becomes chapters and the next level down becomes
     lessons; long lessons are split at paragraph/sentence boundaries (~900 words);
   - with no convincing headings the document becomes one chapter plus a warning.
3. **Review (admin).** The modal shows the detected structure and word counts.
   Chapter titles can be renamed, chapters can be unticked, and the admin chooses
   *append* or *replace* before anything is written.
4. **Commit.** A second POST inserts `course_chapters` + `course_lessons` in one
   transaction. Replace mode deletes the course's existing chapters (their lessons
   and quizzes cascade) and resets `user_section_progress` and enrollment progress
   for that course.

## Student side

Imported lessons behave like hand-written ones: the player shows the text,
**Mark complete** stores a row in `user_section_progress`, chapter progress is
`completed_count / lesson_count` in the sidebar, and the course percentage and
certificate follow the existing rules in `backend/api/student/course-player.php`.
Moving to another lesson resets the reading pane to the top.

## Limits

| Limit | Value |
|---|---|
| Text extraction | browser, PDF.js legacy build (polyfilled) |
| Pages per import | 1 200 |
| PDF size | 60 MB |
| JSON body | 8 MB |
| Chapters per commit | 100 |
| Lessons per commit | 1 000 |
| Lesson text | 60 000 characters (TEXT column) |

Scanned PDFs have no selectable text and are rejected with a message to run OCR
first. Password-protected PDFs are rejected too. Detection is heuristic: review
the preview, and rename/split in the course builder afterwards if needed.

## Dependencies

`pdfjs-dist` (dev-time and code-split at runtime; only loaded when the modal is
opened). Its chunk is excluded from the PWA precache in `vite.config.ts` so
ordinary visitors never download the PDF engine.
