import sqlite3
import openpyxl
import sys
import os

print("=" * 60)
print("AsistNet - Importación Correcta de Aprendices")
print("=" * 60)

try:
    # Rutas
    excel_file = r'C:\wamp64\www\YanguasEjercicios\mockups-asist-net\database\Aprendices.xlsx'
    db_file = r'C:\wamp64\www\YanguasEjercicios\mockups-asist-net\database\Asistnet.db'
    
    # Conectar a SQLite
    conn = sqlite3.connect(db_file)
    cursor = conn.cursor()
    
    # Limpiar tabla
    print("\n📊 Limpiando tabla aprendices...")
    cursor.execute("SELECT COUNT(*) FROM aprendices")
    antes = cursor.fetchone()[0]
    print(f"   Registros actuales: {antes}")
    
    cursor.execute("DELETE FROM aprendices")
    conn.commit()
    print("   ✅ Tabla limpiada")
    
    # Cargar Excel
    print(f"\n📖 Cargando archivo Excel...")
    wb = openpyxl.load_workbook(excel_file, read_only=True, data_only=True)
    
    # Buscar hoja "aprendices"
    if 'aprendices' in wb.sheetnames:
        ws = wb['aprendices']
    elif 'Aprendices' in wb.sheetnames:
        ws = wb['Aprendices']
    else:
        ws = wb.active
    
    print(f"   Hoja: {ws.title}")
    
    # Leer encabezados del Excel
    headers_row = next(ws.iter_rows(min_row=1, max_row=1, values_only=True))
    headers = [str(h).strip().lower() if h else f"col_{i}" for i, h in enumerate(headers_row)]
    
    print(f"\n   Columnas encontradas en Excel:")
    for i, h in enumerate(headers):
        print(f"      {i}: {h}")
    
    # Crear mapeo de columnas (Excel -> SQLite)
    # Mapeo flexible por nombre
    column_map = {}
    for i, excel_col in enumerate(headers):
        # Normalizar nombres
        excel_col_clean = excel_col.lower().strip()
        
        # Mapeo directo o por similitud
        if 'documento' in excel_col_clean or 'doc' in excel_col_clean:
            column_map['documento'] = i
        elif 'tipo' in excel_col_clean and 'identif' in excel_col_clean:
            column_map['tipo_identificacion'] = i
        elif 'nombre' in excel_col_clean and 'apellido' not in excel_col_clean:
            column_map['nombre'] = i
        elif 'apellido' in excel_col_clean:
            column_map['apellido'] = i
        elif 'correo' in excel_col_clean or 'email' in excel_col_clean or 'mail' in excel_col_clean:
            column_map['correo'] = i
        elif 'celular' in excel_col_clean or 'telefono' in excel_col_clean or 'tel' in excel_col_clean:
            column_map['celular'] = i
        elif 'ficha' in excel_col_clean or 'numero_ficha' in excel_col_clean:
            column_map['numero_ficha'] = i
        elif 'estado' in excel_col_clean:
            column_map['estado'] = i
    
    print(f"\n   Mapeo de columnas:")
    for db_col, excel_idx in column_map.items():
        print(f"      {db_col} <- Excel columna {excel_idx} ({headers[excel_idx]})")
    
    # Preparar inserción
    sql = """INSERT INTO aprendices (
        documento, tipo_identificacion, nombre, apellido, 
        correo, celular, numero_ficha, estado
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)"""
    
    print(f"\n⚙️ Importando datos...")
    imported = 0
    errors = 0
    skipped = 0
    
    # Iterar filas (saltar encabezado)
    rows = list(ws.iter_rows(min_row=2, values_only=True))
    total_rows = len(rows)
    print(f"   Total de filas a procesar: {total_rows}")
    
    for i, row in enumerate(rows, start=2):
        # Validar que tenga datos
        if not row or all(cell is None or str(cell).strip() == '' for cell in row):
            skipped += 1
            continue
        
        try:
            # Extraer valores usando el mapeo
            documento = str(row[column_map.get('documento', 0)]) if column_map.get('documento') is not None and row[column_map.get('documento')] else ''
            tipo_id = str(row[column_map.get('tipo_identificacion', 1)]) if column_map.get('tipo_identificacion') is not None and row[column_map.get('tipo_identificacion')] else 'CC'
            nombre = str(row[column_map.get('nombre', 2)]) if column_map.get('nombre') is not None and row[column_map.get('nombre')] else ''
            apellido = str(row[column_map.get('apellido', 3)]) if column_map.get('apellido') is not None and row[column_map.get('apellido')] else ''
            correo = str(row[column_map.get('correo', 4)]) if column_map.get('correo') is not None and row[column_map.get('correo')] else ''
            celular = str(row[column_map.get('celular', 5)]) if column_map.get('celular') is not None and row[column_map.get('celular')] else ''
            ficha = str(row[column_map.get('numero_ficha', 6)]) if column_map.get('numero_ficha') is not None and row[column_map.get('numero_ficha')] else ''
            estado = str(row[column_map.get('estado', 7)]) if column_map.get('estado') is not None and row[column_map.get('estado')] else 'activo'
            
            # Validar documento no vacío
            if not documento or documento == 'None':
                skipped += 1
                continue
            
            cursor.execute(sql, (documento, tipo_id, nombre, apellido, correo, celular, ficha, estado))
            imported += 1
            
            if imported % 500 == 0:
                print(f"   Procesados: {imported}/{total_rows}...")
                conn.commit()
                
        except Exception as e:
            errors += 1
            if errors < 5:
                print(f"   ⚠️ Error en fila {i}: {e}")
    
    conn.commit()
    
    # Verificar
    cursor.execute("SELECT COUNT(*) FROM aprendices")
    total = cursor.fetchone()[0]
    
    # Muestra de datos
    print(f"\n📋 Muestra de datos importados:")
    cursor.execute("SELECT documento, nombre, apellido, numero_ficha FROM aprendices LIMIT 3")
    muestra = cursor.fetchall()
    for m in muestra:
        print(f"   Doc: {m[0]}, Nombre: {m[1]} {m[2]}, Ficha: {m[3]}")
    
    print("\n" + "=" * 60)
    print("✅ IMPORTACIÓN COMPLETADA")
    print("=" * 60)
    print(f"📊 Registros importados: {imported}")
    print(f"⚠️ Errores: {errors}")
    print(f"⏭️ Omitidos: {skipped}")
    print(f"💾 Total en base de datos: {total}")
    print("=" * 60)
    
    conn.close()
    wb.close()
    
except Exception as e:
    print(f"\n❌ Error fatal: {e}")
    import traceback
    traceback.print_exc()
    sys.exit(1)
