<!DOCTYPE html>
    <html lang="pt-br">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Error</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                background-color: #0f131e;
                color: #DDD;
                display: flex;
                justify-content: center;
                align-items: center;
                height: 100vh;
                margin: 0;
            }

            .container{
                max-width: 1400px;
                padding: 0 50px;
            }

            h1 {
                margin: 0 0 30px;
                font-size: 2em;
                color: #FFF;
            }

            hr{
                border-color: #111725;
            }

            .error-container {
                background-color: #111725;
                border: 1px solid #1e2735;
                padding: 50px 60px 60px;
                border-radius: 8px;
                box-shadow: 0 2px 110px rgba(206, 35, 35, 0.4);
            }
            
            .error-container .type{
                background-color: #ef444433;
                padding: 10px 20px;
                border-radius: 25px;
                color: rgb(239 68 68);
                margin-bottom: 30px;
                display: inline-block;
            }

            .error-container h2 {
                margin: 0 0 50px;
                /* font-size: 2em; */
                color: #FFF;
            }

            .error-container p {
                margin: 0 0 60px;
                font-size: 1.2em;
            }
            .error-container a {
                color: #CCC;
                text-decoration: none;
                font-weight: bold;
                border: 1px solid #1e2735;
                padding: 20px;
                border-radius: 8px;
                background-color: #314055;
            }
            .error-container a:hover {
                background-color: #333;
            }

            h4{
                font-weight: normal;
                font-family: monospace;
                font-size: 1.1em;
                color: #ef4444;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>Internal Server Error</h1>

            <div class="error-container">
                <!-- <div class="type">RouteNotFoundException</div> -->

                <h2><?php echo $_GET["title"]; ?></h2>
                
                <h4><?php echo $_GET["call"]; ?></h4>


                <pre><?php echo $_GET["message"]; ?></pre>
                <br><br>
                <a href="<?=HTTP?>">Voltar para a página inicial</a>
            </div>
        </div>
    </body>
</html>