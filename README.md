# GitHub Stars

> Динамика звёзд репозиториев из GitHub API

## Зачем это нужно

Этот skill показывает историю звёзд ваших репозиториев и позволяет сравнивать популярность проектов. Данные помогают:

- **Отследить рост популярности** — как набираются звёзды со временем
- **Сравнить репозитории** — какие проекты успешнее
- **Найти топ-репозитории** — самые популярные проекты пользователя
- **Оценить эффект публикаций** — как статьи/релизы влияют на звёзды

## Что вы получите

Отчёт в форматах CSV и Markdown:

| Файл | Содержание |
|------|------------|
| `github_stars_history.*` | История звёзд по датам |
| `github_stars_compare.*` | Сравнение репозиториев |
| `github_stars_top.*` | Топ репозиториев по звёздам |

## Зависимости

Требует установленный [github-core](https://github.com/prikotov/github-core)

## Установка

Skill совместим с различными AI-агентами. Примеры ниже даны для OpenCode — для других инструментов смотрите их документацию по установке skills.

```bash
# Сначала установите core
git clone https://github.com/prikotov/github-core.git .opencode/skills/github-core

# Затем этот skill
git clone https://github.com/prikotov/github-stars.git .opencode/skills/github-stars
```

## Использование

### Напрямую через PHP

```bash
# Базовые запросы
php .opencode/skills/github-stars/stars.php                    # текущие метрики для default_repo
php .opencode/skills/github-stars/stars.php --repo my-project  # конкретный репозиторий

# С параметрами
php .opencode/skills/github-stars/stars.php --days 60          # история за 60 дней
php .opencode/skills/github-stars/stars.php --top 20           # топ-20 репозиториев
php .opencode/skills/github-stars/stars.php -c repo1,repo2     # сравнение репозиториев
```

### Параметры

| Параметр | Сокращение | Описание | Пример |
|----------|------------|----------|--------|
| `--repo` | `-r` | Репозиторий из конфига | `--repo my-project` |
| `--compare` | `-c` | Сравнить репозитории | `-c repo1,repo2` |
| `--days` | `-d` | За сколько дней | `-d 60` |
| `--top` | `-t` | Топ репозиториев пользователя | `-t 20` |

### Ограничения API

⚠️ **GitHub API ограничения:**
- История звёзд ограничена (API возвращает последние 100)
- Rate limit: 5000 запросов/час

### Через агента

После установки skill агент автоматически узнаёт о нём. Примеры запросов:

```
Покажи текущие звёзды для репозитория playbook
```

```
Сравни популярность репозиториев metrika-core и metrika-search
```

```
Какие мои репозитории имеют больше всего звёзд?
```

## Результаты

Отчёты сохраняются в папку с датой:

```
github_reports/
└── 2026-03-06/
    ├── github_stars_history_2026-03-06_10-30-15.csv
    ├── github_stars_history_2026-03-06_10-30-15.md
    ├── github_stars_compare_2026-03-06_10-30-15.csv
    ├── github_stars_compare_2026-03-06_10-30-15.md
    ├── github_stars_top_2026-03-06_10-30-15.csv
    └── github_stars_top_2026-03-06_10-30-15.md
```

CSV открывается в Excel/LibreOffice, Markdown — в любом текстовом редакторе или напрямую в Obsidian.

---

> Постановка задач, архитектура, ревью — [Dmitry Prikotov](https://prikotov.pro/), реализация — GLM-5 в [OpenCode](https://opencode.ai)
