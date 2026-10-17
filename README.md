# 📝 Мини-сервис заметок (Notes API)

RESTful API заметок на **Symfony 7** + минимальный UI на **React** + **Docker** + **Swagger** + **PHPUnit**.

## Стек

| Слой | Технологии |
|------|-----------|
| Backend | PHP 8.3, Symfony 7, Doctrine ORM, SQLite |
| Frontend | React 18, Vite, Nginx |
| Тесты | PHPUnit (symfony/phpunit-bridge) |
| Документация | Swagger UI (NelmioApiDocBundle) |
| Инфраструктура | Docker, Docker Compose |

## API

| Метод | Endpoint | Описание |
|-------|----------|----------|
| `GET` | `/api/notes` | Список всех заметок |
| `GET` | `/api/notes/{id}` | Просмотр одной заметки |
| `POST` | `/api/notes` | Создание заметки |
| `PUT/PATCH` | `/api/notes/{id}` | Редактирование заметки |
| `DELETE` | `/api/notes/{id}` | Удаление заметки |

Все методы валидируют входные данные:
- `title` — обязателен, до 255 символов
- `content` — обязателен, до 10000 символов
- невалидный JSON → `400`

### Примеры запросов

```bash
# Создать
curl -X POST http://localhost:8080/api/notes \
  -H "Content-Type: application/json" \
  -d '{"title": "Первая заметка", "content": "Привет, мир!"}'

# Список
curl http://localhost:8080/api/notes

# Обновить
curl -X PUT http://localhost:8080/api/notes/1 \
  -H "Content-Type: application/json" \
  -d '{"title": "Новый заголовок"}'

# Удалить
curl -X DELETE http://localhost:8080/api/notes/1
```

## 🚀 Запуск (одна команда)

```bash
docker compose up -d --build
```

Готово:

| Что | URL |
|-----|-----|
| UI (React) | http://localhost:3000 |
| API | http://localhost:8080/api/notes |
| Swagger UI | http://localhost:3000/api/doc |
| OpenAPI JSON | http://localhost:8080/api/doc.json |

Swagger доступен и напрямую с бэкенда: http://localhost:8080/api/doc

Остановить:

```bash
docker compose down
```