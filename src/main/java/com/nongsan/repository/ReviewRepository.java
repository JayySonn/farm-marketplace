package com.nongsan.repository;

import com.nongsan.entity.Review;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;
import org.springframework.data.repository.query.Param;
import org.springframework.stereotype.Repository;

import java.util.List;
import java.util.Optional;

@Repository
public interface ReviewRepository extends JpaRepository<Review, Integer> {
    @Query("SELECT d FROM Review d LEFT JOIN FETCH d.nguoiMua " +
           "WHERE d.maNS = :maNS ORDER BY d.ngayDG DESC")
    List<Review> findByMaNSOrderByNgayDGDesc(@Param("maNS") Integer maNS);

    @Query("SELECT d FROM Review d LEFT JOIN FETCH d.nguoiMua ORDER BY d.ngayDG DESC")
    List<Review> findAllByOrderByNgayDGDesc();

    long countByMaNS(Integer maNS);

    Optional<Review> findFirstByMaNguoiMuaAndMaNSAndMaDHOrderByMaDGDesc(
            Integer maNguoiMua, Integer maNS, Integer maDH);

    @Query("SELECT AVG(d.soSao) FROM Review d WHERE d.maNS = :maNS")
    Double getAverageRatingByMaNS(@Param("maNS") Integer maNS);
}
