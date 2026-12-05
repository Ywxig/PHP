-- 002: записи дневника (связь многие-к-одному с moods)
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
