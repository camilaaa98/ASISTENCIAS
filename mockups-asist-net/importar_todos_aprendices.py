import sqlite3
import openpyxl
import sys
import os

print("=" * 70)
print("AsistNet - Importación COMPLETA de Aprendices")
print("=" * 70)

try:
    # Rutas
    excel_file = r'C:\wamp64\www\YanguasEjercicios\mockups-asist-net\database\Aprendices.xlsx'
    db_file = r'C:\wamp64\www\YanguasEjercicios\mockups-asist-net\database\Asistnet.db'
    
    # Conectar a SQLite
    conn = sqlite3.connect(db_file)
    cursor = conn.cursor()
    
    # Limpiar tabla
    print("\n📊 Limpiando tabla aprendices...")
    cursor.execute("DELETE FROM aprendices")
    conn.commit()
    print("   ✅ Tabla limpiada")
    
    # Cargar Excel
    print(f"\n📖 Cargando archivo Excel...")
    wb = openpyxl.load_workbook(excel_file, read_only=True, data_only=True)
    
    if 'aprendices' in wb.sheetnames:
        ws = wb['aprendices']
    elif 'Aprendices' in wb.sheetnames:
        ws = wb['Aprendices']
    else:
        ws = wb.active
    
    print(f"   Hoja: {ws.title}")
    
    # Leer encabezados
    headers_row = next(ws.iter_rows(min_row=1, max_row=1, values_only=True))
    headers = [str(h).strip().lower() if h else f"col_{i}" for i, h in enumerate(headers_row)]
    
    print(f"\n   Encabezados: {headers}")
    
    # Crear mapeo automático
    column_map = {}
    for i, h in enumerate(headers):
        h_clean = h.lower().strip()
        if 'documento' in h_clean and 'tipo' not in h_clean:
            column_map['documento'] = i
        elif 'tipo' in h_clean:
            column_map['tipo_identificacion'] = i
        elif 'nombre' in h_clean and 'apellido' not in h_clean:
            column_map['nombre'] = i
        elif 'apellido' in h_clean:
            column_map['apellido'] = i
        elif 'correo' in h_clean or 'email' in h_clean:
            column_map['correo'] = i
        elif 'celular' in h_clean or 'telefono' in h_clean:
            column_map['celular'] = i
        elif 'ficha' in h_clean:
            column_map['numero_ficha'] = i
        elif 'estado' in h_clean:
            column_map['estado'] = i
    
    print(f"\n   Mapeo de columnas:")
    for k, v in column_map.items():
        print(f"      {k} <- columna {v} ({headers[v]})")
    
    # Preparar inserción
    sql = """INSERT INTO aprendices (
        documento, tipo_identificacion, nombre, apellido, 
        correo, celular, numero_ficha, estado
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)"""
    
    print(f"\n⚙️ Importando TODOS los datos (sin omitir filas)...")
    imported = 0
    errors = []
    
    # Iterar TODAS las filas
    rows = list(ws.iter_rows(min_row=2, values_only=True))
    total_rows = len(rows)
    print(f"   Total de filas en Excel: {total_rows}")
    
    for row_num, row in enumerate(rows, start=2):
        try:
            # Extraer valores con el mapeo
            def get_val(key, default=''):
                idx = column_map.get(key)
                if idx is not None and idx < len(row) and row[idx] is not None:
                    val = str(row[idx]).strip()
                    return val if val and val != 'None' else default
                return default
            
            documento = get_val('documento', '')
            tipo_id = get_val('tipo_identificacion', 'CC')
            nombre = get_val('nombre', '')
            apellido = get_val('apellido', '')
            correo = get_val('correo', '')
            celular = get_val('celular', '')
            ficha = get_val('numero_ficha', '')
            estado = get_val('estado', 'activo')
            
            # Insertar SIEMPRE (incluso si documento está vacío, para mantener el conteo)
            cursor.execute(sql, (documento, tipo_id, nombre, apellido, correo, celular, ficha, estado))
            imported += 1
            
            if imported % 1000 == 0:
                print(f"   Procesados: {imported}/{total_rows}...")
                conn.commit()
                
        except Exception as e:
            errors.append(f"Fila {row_num}: {e}")
    
    conn.commit()
    
    # Verificar
    cursor.execute("SELECT COUNT(*) FROM aprendices")
    total = cursor.fetchone()[0]
    
    print("\n" + "=" * 70)
    print("✅ IMPORTACIÓN COMPLETADA")
    print("=" * 70)
    print(f"📊 Registros en Excel: {total_rows}")
    print(f"📊 Registros importados: {imported}")
    print(f"💾 Total en base de datos: {total}")
    print(f"⚠️ Errores: {len(errors)}")
    
    if errors:
        print("\nPrimeros errores:")
        for err in errors[:5]:
            print(f"   {err}")
    
    if total != total_rows:
        print(f"\n⚠️ ADVERTENCIA: Diferencia de {total_rows - total} registros")
    else:
        print(f"\n✅ PERFECTO: Todos los {total} registros importados correctamente")
    
    print("=" * 70)
    
    conn.close()
    wb.close()
    
except Exception as e:
    print(f"\n❌ Error fatal: {e}")
    import traceback
    traceback.print_exc()
    sys.exit(1)
