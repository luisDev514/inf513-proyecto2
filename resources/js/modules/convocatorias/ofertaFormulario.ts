import type { ValoresOferta } from './esquemasOfertas';
import type { OfertaConvocatoria } from './types';

const valoresVacios: ValoresOferta = {
  tipo: 'Catedra',
  cantidad_plazas: '1',
  id_materia: '',
  id_tipo_laboratorio: '',
  areas: [],
};

const valoresDeOferta = (oferta: OfertaConvocatoria): ValoresOferta => ({
  tipo: oferta.tipo,
  cantidad_plazas: String(oferta.cantidad_plazas),
  id_materia: oferta.materia ? String(oferta.materia.id_materia) : '',
  id_tipo_laboratorio: oferta.tipo_laboratorio
    ? String(oferta.tipo_laboratorio.id_tipo_laboratorio)
    : '',
  areas: (oferta.areas ?? []).map((area) => ({
    id_area_conocimiento: String(area.id_area_conocimiento),
    ponderacion: area.ponderacion.toFixed(2),
  })),
});

export { valoresDeOferta, valoresVacios };
