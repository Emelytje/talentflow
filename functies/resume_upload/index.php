<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
<?php

include '../../config/functions.php';
include '../../config/database/connect.php';

if(isset($_FILES['cv']) && $_FILES['cv']['error'] == UPLOAD_ERR_OK) {
    $fileType = mime_content_type($_FILES['cv']['tmp_name']);
    if ($fileType == 'application/pdf') {
        $uploadDir = __DIR__ . '/';
        $uploadFile = $uploadDir . 'temp.pdf';

        if (move_uploaded_file($_FILES['cv']['tmp_name'], $uploadFile)) {
            echo "File is valid, and was successfully uploaded.\n";

            $detailsArray = pdfQuery('temp.pdf');
            /*$detailsArray = '{
    "consultant": {
      "first_name": "Dante",
      "last_name": "Gallardo Ledon",
      "email": "dantegallardoledon@gmail.com",
      "phone": "0478102541",
      "birthdate": "1999-07-01"
    },
    "diplomas": [
      {
        "diploma": "6 Applicatie en Databeheer",
        "year": "not found"
      }
    ],
    "experiences": [
      {
        "company_name": "SI EVENTOS",
        "job_title": "Ober en delivery koerier",
        "start_date": "2023-07-01",
        "end_date": "2023-11-30"
      },
      {
        "company_name": "HOTEL MARTINS PATERSHOF",
        "job_title": "Ober, barman, roomservice",
        "start_date": "2023-11-01",
        "end_date": "2024-05-31"
      }
    ],
    "languages": [
      {
        "language": "Engels",
        "level": "Fluent"
      },
      {
        "language": "Nederlands",
        "level": "Fluent"
      },
      {
        "language": "Frans",
        "level": "Intermediate"
      }
    ],
    "references": "not found",
    "skills": [
      {
        "skill_name": "Samenwerken in teams",
        "description": "Effectief werken binnen een teamomgeving",
        "level": "Advanced"
      },
      {
        "skill_name": "Werken aan grote projecten",
        "description": "Ervaring met het beheren en uitvoeren van grote projecten",
        "level": "Advanced"
      },
      {
        "skill_name": "Databases (SQL, PHP)",
        "description": "Kennis van SQL-databases en PHP voor databasebeheer",
        "level": "Intermediate"
      },
      {
        "skill_name": "Web development (HTML, CSS, JS)",
        "description": "Ervaring met front-end webontwikkeling",
        "level": "Advanced"
      },
      {
        "skill_name": "Coderen in Java",
        "description": "Basisvaardigheden in Java-programmering",
        "level": "Intermediate"
      },
      {
        "skill_name": "Project management",
        "description": "Ervaring met het plannen en beheren van projecten",
        "level": "Intermediate"
      },
      {
        "skill_name": "Diagrammen met UML",
        "description": "Kennis van UML-diagrammen voor softwareontwerp",
        "level": "Intermediate"
      }
    ]
  }';*/

            //$detailsArray = json_decode($detailsArray, true);
            $consultant = $detailsArray['consultant'];
            $diplomas = $detailsArray['diplomas'];
            $experiences = $detailsArray['experiences'];
            $languages = $detailsArray['languages'];
            $references = $detailsArray['references'];
            $skills = $detailsArray['skills'];

            $consultantQuery = "INSERT INTO consultant (first_name, last_name, email, birthdate, phone_number) VALUES ('{$consultant['first_name']}', '{$consultant['last_name']}', '{$consultant['email']}', '{$consultant['birthdate']}', '{$consultant['phone']}')";
            $consultantResult = $mysqli->query($consultantQuery);
            $id = $mysqli->insert_id;
            

            if(!($diplomas == "not found")){
                foreach ($diplomas as $diploma) {
                    $diplomaQuery = "INSERT INTO consultant_diploma (consultant_id, diploma, year) VALUES ($id, '{$diploma['diploma']}', '{$diploma['year']}')";
                    $diplomaResult = $mysqli->query($diplomaQuery);
                }    
            }

            if(!($languages == "not found")){
                foreach ($languages as $language) {
                    $languageQuery = "INSERT INTO consultant_language (consultant_id, language, level) VALUES ($id, '{$language['language']}', '{$language['level']}')";
                    $languageResult = $mysqli->query($languageQuery);
                }
            }

            if(!($references == "not found")){
                foreach ($references as $reference) {
                    $referenceQuery = "INSERT INTO consultant_reference (consultant_id, name, email, phone_number, relation) VALUES ($id, '{$reference['name']}', '{$reference['email']}', '{$reference['phone']}', '{$reference['relation']}')";
                    $referenceResult = $mysqli->query($referenceQuery);
                }
            }

            if(!($skills == "not found")){
                foreach ($skills as $skill) {
                    $skillQuery = "INSERT INTO consultant_skill (consultant_id, skill) VALUES ($id, '{$skill['skill_name']}')";
                    $skillResult = $mysqli->query($skillQuery);
                }
            }   

            if(!($experiences == "not found")){
                foreach ($experiences as $experience) {
                    $experienceQuery = "INSERT INTO consultant_experience (consultant_id, workplace_name, position, start_date, end_date) VALUES ($id, '{$experience['company_name']}', '{$experience['job_title']}', '{$experience['start_date']}', '{$experience['end_date']}')";
                    $experienceResult = $mysqli->query($experienceQuery);
                }
            }

            //save file to /resumes with $id as the name
            $newFilePath = __DIR__ . '/resumes/' . $id . '.pdf';
            rename($uploadFile, $newFilePath);



        } else {
            echo "Possible file upload attack!\n";
        }
    } else {
        echo "Error: Only PDF files are allowed.\n";
    }
}

?>

<form action="index.php" method="post" enctype="multipart/form-data">
<input type="file" name="cv" id="file" accept="application/pdf">
<input type="submit" value="Submit">
</form>

</body>
</html>



