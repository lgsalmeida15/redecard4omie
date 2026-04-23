document.addEventListener("DOMContentLoaded", function() {
    // Enviar a requisição AJAX para atualizar os dados de status e observação
    const forms = document.querySelectorAll("form");

    forms.forEach(form => {
        form.addEventListener("submit", function(event) {
            event.preventDefault(); // Impede o envio tradicional do formulário

            const formData = new FormData(form); // Cria um objeto FormData com os dados do formulário

            // Envia a requisição AJAX para o arquivo PHP responsável por atualizar o banco de dados
            fetch('atualizar.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert("Dados atualizados com sucesso!"); // Mensagem de sucesso
                } else {
                    alert("Erro ao atualizar os dados."); // Mensagem de erro
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                alert("Ocorreu um erro na requisição.");
            });
        });
    });
});
