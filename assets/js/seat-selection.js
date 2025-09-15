// Script para la selección de butacas
document.addEventListener('DOMContentLoaded', function() {
    
    const seatsMap = document.getElementById('seatsMap');
    let selectedSeats = [];
    
    // Generar mapa de butacas
    function generateSeatMap(rows = 10, seatsPerRow = 12) {
        seatsMap.innerHTML = '';
        seatsMap.style.gridTemplateColumns = `repeat(${seatsPerRow}, 1fr)`;
        
        for (let row = 1; row <= rows; row++) {
            for (let seat = 1; seat <= seatsPerRow; seat++) {
                const seatElement = document.createElement('div');
                seatElement.className = 'seat available';
                seatElement.dataset.row = row;
                seatElement.dataset.seat = seat;
                seatElement.dataset.seatId = `${row}-${seat}`;
                
                // Simular algunos asientos ocupados
                if (Math.random() < 0.2) {
                    seatElement.className = 'seat occupied';
                }
                
                seatElement.addEventListener('click', selectSeat);
                seatsMap.appendChild(seatElement);
            }
        }
    }
    
    // Seleccionar butaca
    function selectSeat(event) {
        const seat = event.target;
        
        if (seat.classList.contains('occupied')) {
            return;
        }
        
        if (seat.classList.contains('selected')) {
            seat.classList.remove('selected');
            seat.classList.add('available');
            selectedSeats = selectedSeats.filter(s => s !== seat.dataset.seatId);
        } else {
            seat.classList.remove('available');
            seat.classList.add('selected');
            selectedSeats.push(seat.dataset.seatId);
        }
        
        updateSeatSummary();
    }
    
    // Actualizar resumen de butacas
    function updateSeatSummary() {
        console.log('Butacas seleccionadas:', selectedSeats);
        // Aquí puedes actualizar la UI con el resumen
    }
    
    // Confirmar selección
    window.confirmSeats = function() {
        if (selectedSeats.length === 0) {
            alert('Por favor, selecciona al menos una butaca');
            return;
        }
        
        // Enviar datos al servidor
        console.log('Confirmando butacas:', selectedSeats);
    };
    
    // Inicializar mapa
    if (seatsMap) {
        generateSeatMap();
    }
    
});
