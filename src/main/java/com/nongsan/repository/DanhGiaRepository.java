package com.nongsan.repository;

import com.nongsan.entity.DanhGia;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;
import org.springframework.data.repository.query.Param;
import org.springframework.stereotype.Repository;

import java.util.List;

@Repository
public interface DanhGiaRepository extends JpaRepository<DanhGia, Integer> {
    List<DanhGia> findByMaNSOrderByNgayDGDesc(Integer maNS);

    List<DanhGia> findAllByOrderByNgayDGDesc();

    long countByMaNS(Integer maNS);

    @Query("SELECT AVG(d.soSao) FROM DanhGia d WHERE d.maNS = :maNS")
    Double getAverageRatingByMaNS(@Param("maNS") Integer maNS);
}
