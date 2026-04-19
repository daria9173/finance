// Получаем данные пользователя
const userId = localStorage.getItem('user_id');
const username = localStorage.getItem('username');

// Если нет авторизации - уходим на вход
if (!userId) {
    window.location.href = 'login.html';
}

// Приветствие
document.getElementById('welcome-user').textContent = `👋 Привет, ${username}!`;

// Загрузка данных
async function loadData() {
    try {
        const response = await fetch(`user_api.php?user_id=${userId}`);
        const data = await response.json();
        
        console.log('Загружены данные:', data);
        
        // Обновляем баланс
        document.getElementById('balance').textContent = (data.balance || 0).toFixed(2) + ' ₽';
        document.getElementById('total-income').textContent = (data.total_income || 0).toFixed(2) + ' ₽';
        document.getElementById('total-expense').textContent = (data.total_expense || 0).toFixed(2) + ' ₽';
        
        // Показываем транзакции
        const transactions = data.transactions || [];
        const tbody = document.getElementById('transactions-list');
        tbody.innerHTML = '';
        
        if (transactions.length === 0) {
            const row = tbody.insertRow();
            const cell = row.insertCell(0);
            cell.colSpan = 6;
            cell.textContent = 'Нет операций. Добавьте первую!';
            cell.style.textAlign = 'center';
            return;
        }
        
        for (let t of transactions) {
            const row = tbody.insertRow();
            row.className = t.type === 'income' ? 'income-row' : 'expense-row';
            
            row.insertCell(0).textContent = t.transaction_date;
            row.insertCell(1).textContent = t.type === 'income' ? '💰 Доход' : '💸 Расход';
            row.insertCell(2).textContent = t.category;
            row.insertCell(3).textContent = t.description || '-';
            row.insertCell(4).textContent = (t.type === 'income' ? '+' : '-') + parseFloat(t.amount).toFixed(2) + ' ₽';
            
            const deleteCell = row.insertCell(5);
            const deleteBtn = document.createElement('button');
            deleteBtn.textContent = 'Удалить';
            deleteBtn.className = 'delete-btn';
            deleteBtn.onclick = () => deleteTransaction(t.id);
            deleteCell.appendChild(deleteBtn);
        }
    } catch (error) {
        console.error('Ошибка загрузки:', error);
        alert('Ошибка загрузки данных');
    }
}

// Добавление транзакции
document.getElementById('transaction-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const transaction = {
        user_id: parseInt(userId),
        type: document.getElementById('type').value,
        amount: parseFloat(document.getElementById('amount').value),
        category: document.getElementById('category').value,
        description: document.getElementById('description').value,
        transaction_date: document.getElementById('transaction_date').value
    };
    
    if (isNaN(transaction.amount) || transaction.amount <= 0) {
        alert('Введите корректную сумму');
        return;
    }
    
    try {
        const response = await fetch('user_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(transaction)
        });
        
        const result = await response.json();
        console.log('Результат добавления:', result);
        
        if (result.success) {
            document.getElementById('transaction-form').reset();
            document.getElementById('transaction_date').valueAsDate = new Date();
            loadData();
        } else {
            alert('Ошибка: ' + (result.error || 'Неизвестная ошибка'));
        }
    } catch (error) {
        console.error('Ошибка добавления:', error);
        alert('Ошибка при добавлении');
    }
});

// Удаление
async function deleteTransaction(id) {
    if (!confirm('Удалить?')) return;
    
    try {
        const response = await fetch(`user_api.php?id=${id}&user_id=${userId}`, {
            method: 'DELETE'
        });
        
        const result = await response.json();
        
        if (result.success) {
            loadData();
        } else {
            alert('Ошибка удаления');
        }
    } catch (error) {
        console.error('Ошибка удаления:', error);
    }
}

// Выход
function logout() {
    localStorage.clear();
    window.location.href = 'login.html';
}

// Устанавливаем сегодняшнюю дату
document.getElementById('transaction_date').valueAsDate = new Date();

// Загружаем данные
loadData();