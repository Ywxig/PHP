-- schema.sql
-- Полная схема базы данных «Дневник настроения».
-- Можно выполнить вручную: sqlite3 data/mood.sqlite < schema.sql

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS moods (
    id    INTEGER PRIMARY KEY AUTOINCREMENT,
    code  TEXT    NOT NULL UNIQUE,
    label TEXT    NOT NULL,
    icon  TEXT    NOT NULL DEFAULT ''
);

CREATE TABLE IF NOT EXISTS entries (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    mood_id    INTEGER NOT NULL,
    title      TEXT    NOT NULL,
    author     TEXT    NOT NULL,
    entry_date TEXT    NOT NULL,
    note       TEXT    NOT NULL,
    created_at TEXT    NOT NULL,
    CONSTRAINT fk_entries_mood
        FOREIGN KEY (mood_id) REFERENCES moods (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_entries_mood_id ON entries (mood_id);
CREATE INDEX IF NOT EXISTS idx_entries_entry_date ON entries (entry_date);

CREATE TABLE IF NOT EXISTS tags (
    id    INTEGER PRIMARY KEY AUTOINCREMENT,
    code  TEXT    NOT NULL UNIQUE,
    label TEXT    NOT NULL
);

CREATE TABLE IF NOT EXISTS entry_tags (
    entry_id INTEGER NOT NULL,
    tag_id   INTEGER NOT NULL,
    PRIMARY KEY (entry_id, tag_id),
    CONSTRAINT fk_entry_tags_entry
        FOREIGN KEY (entry_id) REFERENCES entries (id) ON DELETE CASCADE,
    CONSTRAINT fk_entry_tags_tag
        FOREIGN KEY (tag_id) REFERENCES tags (id) ON DELETE CASCADE
);

INSERT OR IGNORE INTO moods (code, label, icon) VALUES
    ('great', 'Отлично', '😄'),
    ('ok',    'Нормально', '🙂'),
    ('bad',   'Плохо', '😞');

INSERT OR IGNORE INTO tags (code, label) VALUES
    ('work', 'Работа'),
    ('study', 'Учёба'),
    ('family', 'Семья'),
    ('health', 'Здоровье');
