const fs = require('fs');
const path = require('path');

const directoryPath = __dirname;
const menuItem = `
                <li class="menu-item">
                    <a href="admin-asignaciones.html" class="menu-link">
                        <div class="menu-icon"><i class="fas fa-calendar-alt"></i></div>
                        <span>Asignar Instructores</span>
                    </a>
                </li>`;

fs.readdir(directoryPath, (err, files) => {
    if (err) {
        return console.log('Unable to scan directory: ' + err);
    }

    files.forEach((file) => {
        if (file.startsWith('admin-') && file.endsWith('.html') && file !== 'admin-asignaciones.html') {
            const filePath = path.join(directoryPath, file);
            let content = fs.readFileSync(filePath, 'utf8');

            // Verificar si ya existe el enlace
            if (!content.includes('admin-asignaciones.html')) {
                // Insertar después de "Gestionar Fichas"
                const target = '<span>Gestionar Fichas</span>\n                    </a>\n                </li>';
                if (content.includes(target)) {
                    const newContent = content.replace(target, target + menuItem);
                    fs.writeFileSync(filePath, newContent, 'utf8');
                    console.log(`Updated ${file}`);
                }
            }
        }
    });
});
