/* eslint-disable no-unused-vars */
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import Box from '@mui/material/Box';
import Table from '@mui/material/Table';
import TableBody from '@mui/material/TableBody';
import TableCell from '@mui/material/TableCell';
import TableContainer from '@mui/material/TableContainer';
import TablePagination from '@mui/material/TablePagination';
import TableRow from '@mui/material/TableRow';
import Toolbar from '@mui/material/Toolbar';
import Typography from '@mui/material/Typography';
import Paper from '@mui/material/Paper';
import IconButton from '@mui/material/IconButton';
import Tooltip from '@mui/material/Tooltip';
import Button from '@mui/material/Button';
import TextField from '@mui/material/TextField';
import VisibilityIcon from '@mui/icons-material/Visibility';
import AddIcon from '@mui/icons-material/Add';
import { Link } from 'react-router-dom';
import ReservaService from '../../services/ReservaService';
import { formatFecha, rangoHoras } from '../../utils/formatters';
import { normalizar } from '../../utils/servicioFormat';
import { getComparator, stableSort } from '../../utils/tableUtils';
import { SortableTableHead } from '../Layout/SortableTableHead';
import { EstadoChip } from './EstadoChip';

//Encabezados de la tabla (máximo 4 campos + el enlace al detalle)
const headCells = [
  { id: 'id_reserva', numeric: false, label: 'reserva:table.id' },
  { id: 'fecha_cita', numeric: false, label: 'reserva:table.dateTime' },
  { id: 'cliente', numeric: false, label: 'reserva:table.client' },
  { id: 'servicio', numeric: false, label: 'reserva:table.service' },
  { id: 'nombre_estado', numeric: false, label: 'reserva:table.status' },
  { id: 'detail', numeric: false, label: 'common:detail', sortable: false },
];

//Historial de reservas (citas) del encargado
export default function TableReservas() {
  const { t } = useTranslation();
  const [data, setData] = useState([]); //Resultado de consumo del API, respuesta
  const [error, setError] = useState(''); //Error del API
  const [loaded, setLoaded] = useState(false); //Booleano para establecer sí se ha recibido respuesta

  //Llamar al API y obtener la lista de reservas
  useEffect(() => {
    ReservaService.getReservas() //Llamar al servicio para obtener las reservas
      .then((response) => {
        setData(response.data);
        setLoaded(true);
      })
      .catch((error) => {
        console.log(error);
        setError(error);
        setLoaded(true);
      });
  }, []);

  const [order, setOrder] = useState('desc'); //Más reciente primero
  const [orderBy, setOrderBy] = useState('fecha_cita');
  const [page, setPage] = useState(0);
  const [rowsPerPage, setRowsPerPage] = useState(5);
  //Filtros: por cliente y/o por fecha de la cita
  const [filtroCliente, setFiltroCliente] = useState('');
  const [filtroFecha, setFiltroFecha] = useState('');

  const handleRequestSort = (event, property) => {
    const isAsc = orderBy === property && order === 'asc';
    setOrder(isAsc ? 'desc' : 'asc');
    setOrderBy(property);
  };
  const handleChangePage = (event, newPage) => {
    setPage(newPage);
  };
  const handleChangeRowsPerPage = (event) => {
    setRowsPerPage(parseInt(event.target.value, 10));
    setPage(0);
  };
  //Cambiar un filtro y volver a la primera página
  const handleFiltroCliente = (event) => {
    setFiltroCliente(event.target.value);
    setPage(0);
  };
  const handleFiltroFecha = (event) => {
    setFiltroFecha(event.target.value);
    setPage(0);
  };

  //Citas que cumplen los filtros (los dos son opcionales y se pueden combinar)
  const filtrados = data.filter(
    (reserva) =>
      normalizar(reserva.cliente).includes(normalizar(filtroCliente)) &&
      (!filtroFecha || reserva.fecha_cita.slice(0, 10) === filtroFecha),
  );

  const emptyRows = page > 0 ? Math.max(0, (1 + page) * rowsPerPage - filtrados.length) : 0;

  if (!loaded) return <p>{t('common:loading')}</p>;
  if (error) return <p>{t('common:errorPrefix', { message: error.message })}</p>;

  return (
    <Box sx={{ width: '100%' }}>
      <Paper sx={{ width: '100%', mb: 2 }}>
        <Toolbar sx={{ gap: 2, flexWrap: 'wrap', py: 1 }}>
          <Typography sx={{ flex: '1 1 auto' }} variant="h6" id="tableTitle" component="div">
            {t('reserva:table.title')}
          </Typography>
          {/* Filtro por cliente */}
          <TextField
            label={t('reserva:table.filterClient')}
            variant="outlined"
            size="small"
            value={filtroCliente}
            onChange={handleFiltroCliente}
          />
          {/* Filtro por fecha */}
          <TextField
            label={t('reserva:table.filterDate')}
            type="date"
            variant="outlined"
            size="small"
            value={filtroFecha}
            onChange={handleFiltroFecha}
            slotProps={{ inputLabel: { shrink: true } }}
          />
          {/* Registrar reserva */}
          <Button
            component={Link}
            to="/reserva/crear/"
            variant="contained"
            color="secondary"
            startIcon={<AddIcon />}
          >
            {t('reserva:table.create')}
          </Button>
        </Toolbar>
        <TableContainer>
          <Table sx={{ minWidth: 650 }} aria-labelledby="tableTitle">
            <SortableTableHead
              headCells={headCells}
              order={order}
              orderBy={orderBy}
              onRequestSort={handleRequestSort}
            />
            <TableBody>
              {stableSort(filtrados, getComparator(order, orderBy))
                .slice(page * rowsPerPage, page * rowsPerPage + rowsPerPage)
                .map((row) => (
                  <TableRow hover key={row.id_reserva}>
                    <TableCell>{row.id_reserva}</TableCell>
                    <TableCell>
                      {formatFecha(row.fecha_cita)}
                      <Typography variant="caption" display="block" color="text.secondary">
                        {rangoHoras(row.hora_inicio, row.hora_fin)}
                      </Typography>
                    </TableCell>
                    <TableCell>{row.cliente}</TableCell>
                    <TableCell>{row.servicio}</TableCell>
                    <TableCell>
                      <EstadoChip nombre={row.nombre_estado} color={row.color_hex} />
                    </TableCell>
                    <TableCell>
                      <Tooltip title={t('common:viewDetail')}>
                        <IconButton component={Link} to={`/reserva/${row.id_reserva}`} color="primary">
                          <VisibilityIcon />
                        </IconButton>
                      </Tooltip>
                    </TableCell>
                  </TableRow>
                ))}
              {filtrados.length === 0 && (
                <TableRow>
                  <TableCell colSpan={6}>{t('reserva:table.noResults')}</TableCell>
                </TableRow>
              )}
              {emptyRows > 0 && (
                <TableRow style={{ height: 53 * emptyRows }}>
                  <TableCell colSpan={6} />
                </TableRow>
              )}
            </TableBody>
          </Table>
        </TableContainer>
        {/* Paginación */}
        <TablePagination
          rowsPerPageOptions={[5, 10, 25]}
          component="div"
          count={filtrados.length}
          rowsPerPage={rowsPerPage}
          page={page}
          onPageChange={handleChangePage}
          onRowsPerPageChange={handleChangeRowsPerPage}
          labelRowsPerPage={t('common:table.rowsPerPage')}
          labelDisplayedRows={({ from, to, count }) => t('common:table.displayedRows', { from, to, count })}
          getItemAriaLabel={(type) => t(`common:table.${type}`)}
        />
      </Paper>
    </Box>
  );
}
