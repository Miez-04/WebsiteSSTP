<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adjust Certificate Text</title>
    <style>
        body {
            text-align: center;
            font-family: Arial, sans-serif;
        }
        .certificate-container {
            position: relative;
            display: inline-block;
            width: 800px;
            height: 600px;
            background: url('template.jpg') no-repeat center;
            background-size: contain;
        }
        .draggable {
            position: absolute;
            cursor: move;
            background: rgba(255, 255, 255, 0.5);
            padding: 5px;
            border-radius: 5px;
        }
        button {
            margin-top: 20px;
            padding: 10px 15px;
            font-size: 16px;
        }
    </style>
</head>
<body>
    <h2>Adjust Certificate Text</h2>
    <div class="certificate-container">
        <div class="draggable" id="name" style="left: 300px; top: 250px;">John Doe</div>
        <div class="draggable" id="school" style="left: 320px; top: 300px;">ABC School</div>
        <div class="draggable" id="award" style="left: 340px; top: 350px;">Champion</div>
    </div>
    
    <button id="savePositions">Save Positions</button>
    <button id="resetPositions">Reset Positions</button>

    <script>
        const elements = document.querySelectorAll('.draggable');
        let activeElement = null, offsetX = 0, offsetY = 0;

        elements.forEach(element => {
            element.addEventListener('mousedown', (e) => {
                activeElement = element;
                offsetX = e.clientX - element.offsetLeft;
                offsetY = e.clientY - element.offsetTop;
            });

            document.addEventListener('mousemove', (e) => {
                if (activeElement) {
                    activeElement.style.left = `${e.clientX - offsetX}px`;
                    activeElement.style.top = `${e.clientY - offsetY}px`;
                }
            });

            document.addEventListener('mouseup', () => {
                activeElement = null;
            });
        });

        // **Save Positions**
        document.getElementById("savePositions").addEventListener("click", () => {
            const positions = {};
            elements.forEach(el => {
                positions[el.id] = { left: el.style.left, top: el.style.top };
            });

            fetch("save_positions.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(positions)
            }).then(response => response.json())
              .then(data => alert(data.message));
        });

        // **Reset Positions**
        document.getElementById("resetPositions").addEventListener("click", () => {
            fetch("save_positions.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({})
            }).then(response => response.json())
              .then(() => location.reload());
        });

        // **Load Saved Positions**
        fetch("positions.json")
            .then(response => response.json())
            .then(data => {
                Object.keys(data).forEach(id => {
                    document.getElementById(id).style.left = data[id].left;
                    document.getElementById(id).style.top = data[id].top;
                });
            })
            .catch(() => console.log("No saved positions yet."));
    </script>
</body>
</html>
