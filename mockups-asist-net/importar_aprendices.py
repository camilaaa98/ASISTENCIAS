import sqlite3
import openpyxl
import sys
import os

print("=" * 60)
print("AsistNet - Importación de Aprendices")
print("=" * 60)

try:
    # Rutas
    excel_file = r'C:\wamp64\www\YanguasEjercicios\mockups-asist-net\database\Aprendices.xlsx'
    db_file = r'C:\wamp64\www\YanguasEjercicios\mockups-asist-net\database\Asistnet.db'
    
    # Verificar archivos
    if not os.path.exists(excel_file):
        print(f"❌ Error: No se encuentra {excel_file}")
        sys.exit(1)
    
    if not os.path.exists(db_file):
        print(f"❌ Error: No se encuentra {db_file}")
        sys.exit(1)
    
    print(f"✅ Archivo Excel encontrado: {excel_file}")
    print(f"✅ Base de datos encontrada: {db_file}")
    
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
        print(f"   ✅ Hoja 'aprendices' encontrada")
    elif 'Aprendices' in wb.sheetnames:
        ws = wb['Aprendices']
        print(f"   ✅ Hoja 'Aprendices' encontrada")
    else:
        print(f"   ⚠️ Hojas disponibles: {wb.sheetnames}")
        ws = wb.active
        print(f"   Usando hoja activa: {ws.title}")
    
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
        if not row or not row[0]:
            skipped += 1
            continue
        
        try:
            cursor.execute(sql, (
                str(row[0]) if row[0] else '',  # documento
                str(row[1]) if row[1] else 'CC',  # tipo_identificacion
                str(row[2]) if row[2] else '',  # nombre
                str(row[3]) if row[3] else '',  # apellido
                str(row[4]) if row[4] else '',  # correo
                str(row[5]) if row[5] else '',  # celular
                str(row[6]) if row[6] else '',  # numero_ficha
                str(row[7]) if row[7] else 'activo'  # estado
            ))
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
