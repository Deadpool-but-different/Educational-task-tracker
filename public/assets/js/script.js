document.addEventListener('DOMContentLoaded', () => {

    // ========================================
    // МОДАЛЬНОЕ ОКНО ЗАДАЧ
    // ========================================

    const modal = document.getElementById('taskModal');
    const form = document.getElementById('taskForm');

    const openButton = document.getElementById('openCreateModal');
    const closeButton = document.getElementById('closeTaskModal');
    const cancelButton = document.getElementById('cancelTaskModal');

    // Обработчики запускаются только на странице задач
    if (modal && form && openButton && closeButton && cancelButton) {

        const modalTitle = document.getElementById('modalTitle');
        const formAction = document.getElementById('formAction');
        const taskId = document.getElementById('taskId');

        const titleInput = document.getElementById('taskTitle');
        const descriptionInput = document.getElementById('taskDescription');
        const dateInput = document.getElementById('taskDate');
        const statusInput = document.getElementById('taskStatus');
        const categoryInput = document.getElementById('taskCategory');

        const saveButton = document.getElementById('saveTaskButton');

        function openModal() {
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('modal-open');
            titleInput.focus();
        }

        function closeModal() {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('modal-open');
        }

        // Сброс формы с учётом ID справочников
        function resetForm() {
            form.reset();

            formAction.value = 'create';
            taskId.value = '';

            modalTitle.textContent = 'Новая задача';
            saveButton.textContent = 'Создать задачу';

            statusInput.value = statusInput.dataset.defaultValue;
            categoryInput.value = categoryInput.dataset.defaultValue;
        }

        // Открытие формы создания
        openButton.addEventListener('click', () => {
            resetForm();
            openModal();
        });

        // Открытие формы редактирования
        document.querySelectorAll('.edit-task-button').forEach(button => {
            button.addEventListener('click', () => {
                formAction.value = 'update';

                taskId.value = button.dataset.id;
                titleInput.value = button.dataset.title;
                descriptionInput.value = button.dataset.description;
                dateInput.value = button.dataset.date;

                // В select передаются ID из таблиц categories и statuses
                statusInput.value = button.dataset.statusId;
                categoryInput.value = button.dataset.categoryId;

                modalTitle.textContent = 'Редактирование задачи';
                saveButton.textContent = 'Сохранить изменения';

                openModal();
            });
        });

        // Закрытие модального окна
        closeButton.addEventListener('click', closeModal);
        cancelButton.addEventListener('click', closeModal);

        // Закрытие при нажатии на затемнённую область
        modal.addEventListener('click', event => {
            if (event.target === modal) {
                closeModal();
            }
        });

        // Закрытие по клавише Escape
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && modal.classList.contains('is-open')) {
                closeModal();
            }
        });

        // Подтверждение удаления задачи
        document.querySelectorAll('.task-delete-form').forEach(deleteForm => {
            deleteForm.addEventListener('submit', event => {
                if (!confirm('Вы действительно хотите удалить эту задачу?')) {
                    event.preventDefault();
                }
            });
        });
    }

    // ========================================
    // УДАЛЕНИЕ АККАУНТА
    // ========================================

    const deleteDialog = document.getElementById('deleteConfirmDialog');
    const openDeleteButton = document.getElementById('openDeleteDialog');
    const cancelDeleteButton = document.getElementById('cancelDelete');

    if (deleteDialog && openDeleteButton && cancelDeleteButton) {

        // Открытие окна подтверждения
        openDeleteButton.addEventListener('click', () => {
            deleteDialog.showModal();
        });

        // Отмена удаления
        cancelDeleteButton.addEventListener('click', () => {
            deleteDialog.close();
        });

        // Закрытие при нажатии на затемнённую область
        deleteDialog.addEventListener('click', event => {
            if (event.target === deleteDialog) {
                deleteDialog.close();
            }
        });
    }

});



