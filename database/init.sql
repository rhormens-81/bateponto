CREATE TABLE IF NOT EXISTS agendamentos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    horario TEXT NOT NULL, -- Formato HH:mm
    ativo INTEGER DEFAULT 1,
    segunda INTEGER DEFAULT 1,
    terca INTEGER DEFAULT 1,
    quarta INTEGER DEFAULT 1,
    quinta INTEGER DEFAULT 1,
    sexta INTEGER DEFAULT 1,
    sabado INTEGER DEFAULT 0,
    domingo INTEGER DEFAULT 0
);

CREATE TABLE IF NOT EXISTS log_batidas (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    data TEXT NOT NULL, -- Formato YYYY-MM-DD
    horario_previsto TEXT NOT NULL,
    horario_real TEXT,
    status TEXT NOT NULL, -- 'Sucesso' ou 'Falha'
    mensagem TEXT
);
