const fs = require('fs');

const jsFiles = fs.readdirSync(__dirname).filter(f => f.startsWith('MessagesPage-') && f.endsWith('.js'));

jsFiles.forEach(file => {
  let content = fs.readFileSync(file, 'utf8');
  
  // We want to replace the class name of the container holding the icons with "hidden".
  // This avoids altering the React tree structure and preventing confusing React errors (like jsx vs jsxs).
  const targetClass = '"absolute right-3 top-1/2 -translate-y-1/2 flex items-center space-x-1"';
  const newClass = '"hidden"';
  
  if (content.includes(targetClass)) {
    content = content.replace(new RegExp(targetClass.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'g'), newClass);
    fs.writeFileSync(file, content, 'utf8');
    console.log(`Updated ${file}`);
  }
});
