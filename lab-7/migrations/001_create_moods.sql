-- 001: справочник настроений
CREATE TABLE IF NOT EXISTS moods (
    id    INTEGER PRIMARY KEY AUTOINCREMENT,
    code  TEXT    NOT NULL UNIQUE,
    label TEXT    NOT NULL,
    icon  TEXT    NOT NULL DEFAULT ''
);

INSERT OR IGNORE INTO moods (code, label, icon) VALUES
    ('great', 'Отлично', '😄'),
    ('ok',    'Нормально', '🙂'),
    ('bad',   'Плохо', '😞');
