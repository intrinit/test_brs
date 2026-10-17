import { useEffect, useState } from 'react';

const API = '/api/notes';

export default function App() {
    const [notes, setNotes] = useState([]);
    const [title, setTitle] = useState('');
    const [content, setContent] = useState('');
    const [editing, setEditing] = useState(null);
    const [error, setError] = useState('');
    const [loading, setLoading] = useState(true);

    const load = async () => {
        try {
            const res = await fetch(API);
            if (!res.ok) throw new Error('Ошибка загрузки');
            setNotes(await res.json());
        } catch (e) {
            setError('Не удалось загрузить заметки. Бэкенд доступен?');
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        load();
    }, []);

    const reset = () => {
        setTitle('');
        setContent('');
        setEditing(null);
        setError('');
    };

    const onSubmit = async (e) => {
        e.preventDefault();
        setError('');

        const url = editing ? `${API}/${editing.id}` : API;
        const method = editing ? 'PUT' : 'POST';

        try {
            const res = await fetch(url, {
                method,
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ title, content }),
            });

            if (!res.ok) {
                const data = await res.json().catch(() => ({}));
                setError(
                    data.errors
                        ? Object.values(data.errors).flat().join(' ')
                        : data.error || 'Ошибка сохранения'
                );
                return;
            }

            reset();
            await load();
        } catch {
            setError('Сетевая ошибка');
        }
    };

    const onEdit = (note) => {
        setEditing(note);
        setTitle(note.title);
        setContent(note.content);
        setError('');
    };

    const onDelete = async (id) => {
        if (!confirm('Удалить заметку?')) return;
        await fetch(`${API}/${id}`, { method: 'DELETE' });
        if (editing?.id === id) reset();
        await load();
    };

    return (
        <div className="container">
            <h1>📝 Заметки</h1>

            <form className="note-form" onSubmit={onSubmit}>
                <h2>{editing ? 'Редактировать заметку' : 'Новая заметка'}</h2>
                <input
                    type="text"
                    placeholder="Заголовок"
                    value={title}
                    onChange={(e) => setTitle(e.target.value)}
                    maxLength={255}
                />
                <textarea
                    placeholder="Текст заметки"
                    value={content}
                    onChange={(e) => setContent(e.target.value)}
                    rows={4}
                />
                {error && <div className="error">{error}</div>}
                <div className="actions">
                    <button type="submit" className="primary">
                        {editing ? 'Сохранить' : 'Добавить'}
                    </button>
                    {editing && (
                        <button type="button" onClick={reset}>
                            Отмена
                        </button>
                    )}
                </div>
            </form>

            {loading ? (
                <p>Загрузка…</p>
            ) : notes.length === 0 ? (
                <p className="empty">Пока нет заметок. Создайте первую!</p>
            ) : (
                <ul className="notes">
                    {notes.map((note) => (
                        <li key={note.id} className="note">
                            <h3>{note.title}</h3>
                            <p>{note.content}</p>
                            <div className="note-footer">
                                <small>
                                    {new Date(note.updatedAt).toLocaleString('ru-RU')}
                                </small>
                                <div className="note-actions">
                                    <button onClick={() => onEdit(note)}>✏️</button>
                                    <button onClick={() => onDelete(note.id)}>🗑️</button>
                                </div>
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
