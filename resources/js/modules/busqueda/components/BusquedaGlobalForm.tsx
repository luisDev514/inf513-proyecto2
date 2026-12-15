import { useState, type FormEvent } from 'react';
import { useNavigate } from 'react-router-dom';

const BusquedaGlobalForm = () => {
  const navigate = useNavigate();
  const [consulta, setConsulta] = useState('');
  const [error, setError] = useState('');

  const enviar = (evento: FormEvent<HTMLFormElement>): void => {
    evento.preventDefault();
    const normalizada = consulta.trim().replace(/\s+/g, ' ');
    if (normalizada.length < 2) {
      setError('Escribe al menos 2 caracteres para buscar.');
      return;
    }
    if (normalizada.length > 100) {
      setError('La búsqueda admite hasta 100 caracteres.');
      return;
    }

    setError('');
    navigate(`/buscar?q=${encodeURIComponent(normalizada)}`);
  };

  return (
    <form className="flex min-w-0 flex-wrap items-center gap-2" onSubmit={enviar} role="search">
      <label className="sr-only" htmlFor="busqueda-global">
        Buscar en el sistema
      </label>
      <input
        autoComplete="off"
        className="field-input min-h-10 w-44 py-1 sm:w-56"
        id="busqueda-global"
        onChange={(evento) => {
          setConsulta(evento.target.value);
          if (error) setError('');
        }}
        placeholder="Buscar en el sistema"
        type="search"
        value={consulta}
      />
      <button className="secondary-button min-h-10 px-3" type="submit">
        Buscar
      </button>
      {error && (
        <span className="w-full text-xs text-feedback-error" role="alert">
          {error}
        </span>
      )}
    </form>
  );
};

export { BusquedaGlobalForm };
